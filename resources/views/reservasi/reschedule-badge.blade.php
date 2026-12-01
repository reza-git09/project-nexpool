@if ($rescheduleRequest)
    @php
        $rescheduleBadge = match ($rescheduleRequest->status) {
            \App\Models\RescheduleRequest::STATUS_AWAITING_APPROVAL => ['badge-reschedule-pending', 'Menunggu Persetujuan'],
            \App\Models\RescheduleRequest::STATUS_AWAITING_PAYMENT => ['badge-reschedule-approved', 'Disetujui · Menunggu Pembayaran'],
            \App\Models\RescheduleRequest::STATUS_COMPLETED => ['badge-reschedule-approved', 'Berhasil'],
            \App\Models\RescheduleRequest::STATUS_REJECTED => ['badge-reschedule-pending', 'Ditolak'],
            default => ['badge-default', 'Kedaluwarsa'],
        };
    @endphp

    <span class="badge {{ $rescheduleBadge[0] }}">
        <i class="fa-solid fa-calendar-plus"></i>
        Reschedule · {{ $rescheduleBadge[1] }}
    </span>
    <small class="reschedule-dates">
        {{ $rescheduleRequest->tanggal_lama->format('d-m-Y') }}
        →
        {{ $rescheduleRequest->tanggal_baru->format('d-m-Y') }}
    </small>
@endif
