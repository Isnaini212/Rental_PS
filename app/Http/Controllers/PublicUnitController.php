<?php

namespace App\Http\Controllers;

use App\Models\Reservasi;
use App\Models\SesiSewa;
use App\Models\UnitPs;
use App\Services\ReservationGraceService;
use App\Services\UnitSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class PublicUnitController extends Controller
{
    public function __construct(
        protected UnitSessionService $unitSessionService,
        protected ReservationGraceService $reservationGraceService,
    ) {}

    public function index(Request $request): View
    {
        $data = $this->buildStatusPayload($request->query('tanggal'));

        return view('public.home', [
            'initialData' => $data,
        ]);
    }

    public function status(Request $request): JsonResponse
    {
        $data = $this->buildStatusPayload($request->query('tanggal'));

        return response()->json($data);
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildStatusPayload(?string $requestedDate = null): array
    {
        $this->unitSessionService->syncExpiredSessions();
        $this->reservationGraceService->processGraceWindows();

        $now = Carbon::now('Asia/Jakarta');
        $targetDate = $requestedDate
            ? Carbon::parse($requestedDate, 'Asia/Jakarta')->startOfDay()
            : $now->copy()->startOfDay();

        $isToday = $targetDate->isSameDay($now);

        $units = UnitPs::orderBy('id_unit')->get();

        $activeSessions = SesiSewa::where('status_sesi', 'Berjalan')
            ->get()
            ->keyBy('id_unit');

        $todayReservations = Reservasi::whereDate('tanggal_booking', $targetDate->toDateString())
            ->whereIn('status_reservasi', ['Menunggu Check-in', 'Siap Check-in', 'Sudah Check-in'])
            ->orderBy('jadwal_mulai')
            ->get();

        $allSessionsOnDate = SesiSewa::whereDate('waktu_mulai_aktual', $targetDate->toDateString())
            ->whereIn('status_sesi', ['Berjalan', 'Selesai', 'Berhenti Awal'])
            ->get();

        $earliestFinish = null;
        $unitCards = [];

        foreach ($units as $unit) {
            $activeSession = $activeSessions->get($unit->id_unit);
            $nextReservation = $todayReservations
                ->where('id_unit', $unit->id_unit)
                ->whereIn('status_reservasi', ['Menunggu Check-in', 'Siap Check-in'])
                ->first();

            $statusDetail = 'Kosong • Siap main';

            if ($unit->status_unit === 'Sedang Digunakan' && $activeSession) {
                $endTime = $activeSession->waktu_mulai_aktual->copy()->addMinutes($activeSession->durasi_menit);
                $statusDetail = 'Selesai pukul ' . $endTime->format('H:i') . ' WIB';

                if (! $earliestFinish || $endTime->lt($earliestFinish)) {
                    $earliestFinish = $endTime;
                }
            } elseif ($unit->status_unit === 'Dipesan' && $nextReservation) {
                $start = $nextReservation->jadwal_mulai;
                $end = $start->copy()->addHours($nextReservation->durasi_jam);
                $statusDetail = 'Jadwal: ' . $start->format('H:i') . ' - ' . $end->format('H:i') . ' WIB';

                if (! $earliestFinish || $end->lt($earliestFinish)) {
                    $earliestFinish = $end;
                }
            }

            $unitCards[] = [
                'id_unit' => $unit->id_unit,
                'nama_unit' => $unit->nama_unit,
                'jenis_unit' => $unit->jenis_unit,
                'tarif_per_jam' => (float) $unit->tarif_per_jam,
                'tarif_label' => 'Rp ' . number_format((float) $unit->tarif_per_jam, 0, ',', '.') . ' / jam',
                'status_unit' => $unit->status_unit,
                'status_detail' => $statusDetail,
                'booking_url' => url('/reservasi?unit_id=' . $unit->id_unit),
            ];
        }

        // Build 09.00 - 17.00 WIB hourly schedule slots
        $slots = [];
        for ($hour = ReservationGraceService::OPERATING_START_HOUR; $hour < ReservationGraceService::OPERATING_END_HOUR; $hour++) {
            $slotStart = $targetDate->copy()->setTime($hour, 0, 0);
            $slotEnd = $targetDate->copy()->setTime($hour + 1, 0, 0);

            $unitStatuses = [];
            foreach ($units as $unit) {
                $cellStatus = 'Tersedia';
                $cellTone = 'green';

                $overlappingSession = $allSessionsOnDate
                    ->where('id_unit', $unit->id_unit)
                    ->first(function (SesiSewa $sesi) use ($slotStart, $slotEnd, $now) {
                        $sesiStart = $sesi->waktu_mulai_aktual;
                        $sesiEnd = $sesi->status_sesi === 'Berjalan'
                            ? $sesiStart->copy()->addMinutes($sesi->durasi_menit)
                            : ($sesi->updated_at ?? $sesiStart->copy()->addMinutes($sesi->durasi_menit));

                        if ($sesi->status_sesi === 'Berjalan' && $sesiEnd->lt($now)) {
                            $sesiEnd = $now;
                        }

                        return $sesiStart->lt($slotEnd) && $sesiEnd->gt($slotStart);
                    });

                $overlappingReservation = $todayReservations
                    ->where('id_unit', $unit->id_unit)
                    ->whereIn('status_reservasi', ['Menunggu Check-in', 'Siap Check-in'])
                    ->first(function (Reservasi $res) use ($slotStart, $slotEnd) {
                        $resStart = $res->jadwal_mulai;
                        $resEnd = $resStart->copy()->addHours($res->durasi_jam);

                        return $resStart->lt($slotEnd) && $resEnd->gt($slotStart);
                    });

                if ($overlappingSession && $overlappingSession->status_sesi === 'Berjalan') {
                    $cellStatus = 'Sedang Main';
                    $cellTone = 'red';
                } elseif ($overlappingReservation) {
                    $cellStatus = 'Dipesan';
                    $cellTone = 'yellow';
                } elseif ($isToday && $now->greaterThanOrEqualTo($slotEnd)) {
                    $cellStatus = 'Lewat';
                    $cellTone = 'slate';
                } elseif ($isToday && $now->greaterThanOrEqualTo($slotStart)) {
                    $cellStatus = 'Sudah mulai';
                    $cellTone = 'slate';
                } elseif ($targetDate->lt($now->copy()->startOfDay())) {
                    $cellStatus = 'Lewat';
                    $cellTone = 'slate';
                }

                $unitStatuses[] = [
                    'id_unit' => $unit->id_unit,
                    'nama_unit' => $unit->nama_unit,
                    'status' => $cellStatus,
                    'tone' => $cellTone,
                    'booking_url' => $cellStatus === 'Tersedia'
                        ? url('/reservasi?unit_id=' . $unit->id_unit . '&tanggal=' . $targetDate->toDateString() . '&jam=' . $slotStart->format('H:i'))
                        : null,
                ];
            }

            $slots[] = [
                'label' => $slotStart->format('H.i') . ' - ' . $slotEnd->format('H.i'),
                'hour' => $slotStart->format('H:i'),
                'units' => $unitStatuses,
            ];
        }

        $availableCount = $units->where('status_unit', 'Tersedia')->count();

        return [
            'updated_at' => $now->format('H:i:s') . ' WIB',
            'tanggal' => $targetDate->toDateString(),
            'tanggal_label' => $targetDate->locale('id')->translatedFormat('l, d F Y'),
            'total_units' => $units->count(),
            'available_units' => $availableCount,
            'all_full' => $units->count() > 0 && $availableCount === 0,
            'earliest_available_time' => $earliestFinish ? $earliestFinish->format('H:i') . ' WIB' : null,
            'units' => $unitCards,
            'slots' => $slots,
        ];
    }
}
