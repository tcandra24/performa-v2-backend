<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Penilaian KPI {{ $employee }} {{ $period }}</title>
    <style>
        @page {
            margin: 30px 34px 52px 34px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5px;
            color: #1a1a1a;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        h1 {
            font-size: 15px;
            margin: 0;
        }

        h2 {
            font-size: 11px;
            margin: 16px 0 5px 0;
        }

        .company {
            font-size: 10px;
            color: #444;
            margin: 0 0 2px 0;
        }

        .header {
            border-bottom: 2px solid #1a1a1a;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }

        .info td {
            padding: 2px 4px;
            vertical-align: top;
        }

        .info .label {
            width: 16%;
            color: #555;
        }

        .grid th,
        .grid td {
            border: 1px solid #8a8a8a;
            padding: 4px 5px;
            vertical-align: top;
        }

        .grid th {
            background: #e9e9e9;
            text-align: center;
            font-size: 9px;
        }

        .grid tr {
            page-break-inside: avoid;
        }

        .right {
            text-align: right;
        }

        .center {
            text-align: center;
        }

        .chip {
            padding: 1px 7px;
            font-weight: bold;
        }

        .total td {
            background: #f1f1f1;
            font-weight: bold;
        }

        .note {
            border: 1px solid #8a8a8a;
            padding: 6px 8px;
        }

        .footer {
            position: fixed;
            left: 0;
            right: 0;
            bottom: -36px;
            font-size: 8px;
            color: #666;
            border-top: 1px solid #bbb;
            padding-top: 4px;
        }

        .footer .page:before {
            content: counter(page);
        }
    </style>
</head>

<body>
    <div class="footer">
        <table>
            <tr>
                <td>Dicetak {{ $printed_at }} &middot; ID penilaian {{ $id }}</td>
                <td class="right">Halaman <span class="page"></span></td>
            </tr>
        </table>
    </div>

    <div class="header">
        <p class="company">{{ $company }}</p>
        <h1>Lembar Penilaian KPI</h1>
    </div>

    <table class="info">
        <tr>
            <td class="label">Karyawan</td>
            <td>: {{ $employee }}</td>
            <td class="label">Periode</td>
            <td>: {{ $period }}</td>
        </tr>
        <tr>
            <td class="label">Cabang</td>
            <td>: {{ $branch }}</td>
            <td class="label">Indikator</td>
            <td>: {{ $indicator }}</td>
        </tr>
        <tr>
            <td class="label">Departemen</td>
            <td>: {{ $department }}</td>
            <td class="label">Dinilai oleh</td>
            <td>: {{ $assessed_by }}</td>
        </tr>
        <tr>
            <td class="label">Posisi</td>
            <td>: {{ $position }}</td>
            <td class="label">Status</td>
            <td>: {{ $status_label }}@if ($approved_at)
                    , {{ $approved_at }}
                @endif
            </td>
        </tr>
        @if ($revision > 1)
            <tr>
                <td class="label">Revisi</td>
                <td>: ke-{{ $revision }}</td>
                <td></td>
                <td></td>
            </tr>
        @endif
    </table>

    <h2>Hasil Penilaian</h2>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th>Indikator</th>
                <th style="width: 9%;">Satuan</th>
                <th style="width: 9%;">Target</th>
                <th style="width: 8%;">Bobot (%)</th>
                <th style="width: 10%;">Realisasi</th>
                <th style="width: 11%;">Pencapaian (%)</th>
                <th style="width: 7%;">Skor</th>
                <th style="width: 10%;">Nilai</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($details as $row)
                <tr>
                    <td class="center">{{ $row['no'] }}</td>
                    <td>{{ $row['description'] }}</td>
                    <td class="center">{{ $row['unit'] }}</td>
                    <td class="right">{{ $row['target'] }}</td>
                    <td class="right">{{ $row['weight'] }}</td>
                    <td class="right">{{ $row['value'] }}</td>
                    <td class="right">{{ $row['achievement'] }}</td>
                    <td class="center">
                        @if ($row['score_color'])
                            <span class="chip"
                                style="background: {{ $row['score_color'] }}; color: {{ $row['score_text'] }};">{{ $row['score_level'] }}</span>
                        @else
                            {{ $row['score_level'] }}
                        @endif
                    </td>
                    <td class="right">{{ $row['weighted_score'] }}</td>
                </tr>
            @endforeach
            <tr class="total">
                <td colspan="8" class="right">Total nilai</td>
                <td class="right">{{ $total }}</td>
            </tr>
        </tbody>
    </table>
    @if ($note)
        <h2>Catatan Penilai</h2>
        <div class="note">{{ $note }}</div>
    @endif

    <h2>Persetujuan</h2>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 8%;">Level</th>
                <th style="width: 26%;">Approver</th>
                <th style="width: 14%;">Status</th>
                <th style="width: 22%;">Waktu</th>
                <th>Catatan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($approvals as $approval)
                <tr>
                    <td class="center">{{ $approval['level'] }}</td>
                    <td>{{ $approval['name'] }}</td>
                    <td class="center">{{ $approval['status'] }}</td>
                    <td class="center">{{ $approval['time'] }}</td>
                    <td>{{ $approval['note'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>

</html>
