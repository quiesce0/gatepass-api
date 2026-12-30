@php
    $appName = 'Gatepass';

    $permitTypeLabel = match ($permit->permit_type->value) {
        'GOODS' => 'Izin Keluar Barang',
        'EMPLOYEE' => 'Izin Keluar Karyawan',
        default => $permit->permit_type->value,
    };

    $stageLabel = match ($step->stage->value) {
        'DEPARTMENT' => 'Atasan / Departemen',
        'HR' => 'HRD',
        default => $step->stage->value,
    };

    $goodsPermit = $permit->goodsPermit;
    $categoryName = $goodsPermit?->category?->name;

    $ownershipLabel = match ($goodsPermit?->ownership_status?->value) {
        'NONE' => 'Tidak ada',
        'BORROWED' => 'Dipinjamkan',
        'PERSONAL' => 'Milik Pribadi',
        'COOPERATIVE' => 'Koperasi',
        default => $goodsPermit?->ownership_status?->value,
    };

    $plannedOut = $permit->planned_out_at?->locale('id');
    $plannedOutLabel = $plannedOut ? $plannedOut->translatedFormat('d M Y, H:i') : '-';
    $plannedReturnLabel = $permit->planned_return_at?->locale('id')->translatedFormat('d M Y, H:i');

    $expiryDateLabel = ($plannedOut ?? now()->locale('id'))->translatedFormat('d M Y');
    $items = $permit->items ?? collect();

    $labelStyle = 'margin:0 0 2px;font-size:12px;color:#71717a;';
    $valueStyle = 'margin:0;font-size:14px;font-weight:600;color:#18181b;word-break:break-word;';
    $cellStyle = 'width:50%;padding:0 12px 14px 0;vertical-align:top;';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permintaan Persetujuan Izin - {{ $permit->permit_no }}</title>
    <!--[if !mso]><!-->
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Mona+Sans:wght@400;500;600;700&display=swap');
    </style>
    <!--<![endif]-->
    <!--[if mso]>
    <style>
        body, table, td, th, p, a, h1, span, strong {
            font-family: 'Segoe UI', Arial, sans-serif !important;
        }
    </style>
    <![endif]-->
</head>
<body style="margin:0;padding:0;background-color:#f4f4f5;font-family:'Mona Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#18181b;-webkit-font-smoothing:antialiased;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f4f5;padding:36px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background-color:#ffffff;border:1px solid #e4e4e7;border-radius:10px;overflow:hidden;text-align:left;">
                    <tr>
                        <td style="height:4px;background-color:#18181b;font-size:0;line-height:0;">&nbsp;</td>
                    </tr>

                    <tr>
                        <td style="padding:24px 32px 20px;border-bottom:1px solid #f4f4f5;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="vertical-align:middle;">
                                        <span style="font-size:16px;font-weight:700;color:#18181b;letter-spacing:-0.02em;">{{ $appName }}</span>
                                    </td>
                                    <td align="right" style="vertical-align:middle;">
                                        <span style="display:inline-block;padding:4px 10px;font-size:11px;font-weight:600;letter-spacing:0.03em;text-transform:uppercase;color:#18181b;background-color:#f4f4f5;border:1px solid #e4e4e7;border-radius:6px;">{{ $stageLabel }}</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:28px 32px 32px;">
                            <p style="margin:0 0 6px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;color:#71717a;">Permintaan Persetujuan</p>

                            <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;color:#18181b;letter-spacing:-0.02em;line-height:1.25;">{{ $permit->permit_no }}</h1>

                            <p style="margin:0 0 24px;font-size:14px;line-height:1.6;color:#52525b;">
                                Pengajuan <strong>{{ $permitTypeLabel }}</strong> dari <strong>{{ $permit->requester?->full_name ?? '-' }}</strong> menunggu keputusan Anda.
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#fafafa;border:1px solid #e4e4e7;border-radius:8px;margin-bottom:24px;">
                                <tr>
                                    <td style="padding:18px 20px 4px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td style="{{ $cellStyle }}">
                                                    <p style="{{ $labelStyle }}">Pemohon</p>
                                                    <p style="{{ $valueStyle }}">{{ $permit->requester?->full_name ?? '-' }}</p>
                                                </td>
                                                <td style="{{ $cellStyle }}">
                                                    <p style="{{ $labelStyle }}">NIK</p>
                                                    <p style="{{ $valueStyle }}">{{ $permit->requester?->employee_number ?? '-' }}</p>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="{{ $cellStyle }}">
                                                    <p style="{{ $labelStyle }}">Departemen</p>
                                                    <p style="{{ $valueStyle }}">{{ $permit->department?->name ?? '-' }}</p>
                                                </td>
                                                <td style="{{ $cellStyle }}">
                                                    <p style="{{ $labelStyle }}">Waktu keluar</p>
                                                    <p style="{{ $valueStyle }}">{{ $plannedOutLabel }}</p>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="{{ $cellStyle }}">
                                                    <p style="{{ $labelStyle }}">Keperluan</p>
                                                    <p style="{{ $valueStyle }}">{{ $permit->purpose }}</p>
                                                </td>
                                                <td style="{{ $cellStyle }}">
                                                    @if ($plannedReturnLabel)
                                                        <p style="{{ $labelStyle }}">Waktu kembali</p>
                                                        <p style="{{ $valueStyle }}">{{ $plannedReturnLabel }}</p>
                                                    @endif
                                                </td>
                                            </tr>
                                            @if ($goodsPermit)
                                                <tr>
                                                    <td style="{{ $cellStyle }}">
                                                        <p style="{{ $labelStyle }}">Kategori</p>
                                                        <p style="{{ $valueStyle }}">{{ $categoryName ?? '-' }}</p>
                                                    </td>
                                                    <td style="{{ $cellStyle }}">
                                                        <p style="{{ $labelStyle }}">Status barang</p>
                                                        <p style="{{ $valueStyle }}">{{ $ownershipLabel ?? 'Tidak ada' }}</p>
                                                    </td>
                                                </tr>
                                            @endif
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            @if ($items->isNotEmpty())
                                <table width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e4e4e7;border-radius:8px;overflow:hidden;margin-bottom:24px;font-size:13px;">
                                    <thead>
                                        <tr style="background-color:#fafafa;color:#71717a;">
                                            <th align="left" style="width:32px;padding:10px 14px;font-weight:600;border-bottom:1px solid #e4e4e7;">No</th>
                                            <th align="left" style="padding:10px 14px;font-weight:600;border-bottom:1px solid #e4e4e7;">Nama barang</th>
                                            <th align="right" style="width:48px;padding:10px 14px;font-weight:600;border-bottom:1px solid #e4e4e7;">Qty</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($items as $item)
                                            <tr>
                                                <td style="padding:10px 14px;color:#71717a;border-bottom:1px solid #f4f4f5;">{{ $loop->iteration }}</td>
                                                <td style="padding:10px 14px;font-weight:600;border-bottom:1px solid #f4f4f5;">{{ $item->item_name }}</td>
                                                <td align="right" style="padding:10px 14px;font-weight:600;border-bottom:1px solid #f4f4f5;">{{ $item->qty }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:24px;">
                                <tr>
                                    <td>
                                        <a href="{{ $ctaUrl }}" target="_blank" rel="noopener noreferrer" style="display:block;width:100%;box-sizing:border-box;text-align:center;background-color:#18181b;color:#ffffff;font-size:14px;font-weight:600;text-decoration:none;padding:13px 20px;border-radius:8px;">Tinjau &amp; Putuskan Izin</a>
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#fafafa;border-left:3px solid #18181b;border-radius:4px;">
                                <tr>
                                    <td style="padding:12px 16px;font-size:13px;line-height:1.5;color:#52525b;">
                                        Batas waktu persetujuan berlaku hingga <strong style="color:#18181b;">{{ $expiryDateLabel }} pukul 23:59 WIB</strong>. Pengajuan yang belum diputuskan melewati batas waktu tersebut akan dibatalkan otomatis.
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="background-color:#fafafa;padding:16px 32px;border-top:1px solid #e4e4e7;text-align:center;">
                            <p style="margin:0;font-size:12px;color:#a1a1aa;line-height:1.5;">Jangan teruskan email ini. Tautan di dalamnya khusus untuk Anda.<br>&copy; {{ date('Y') }} {{ $appName }}. Email otomatis, mohon tidak membalas.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
