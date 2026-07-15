<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>PAYROLL REGISTER
    {{ strtoupper(strtolower($head->pay_freq)) . ' - ' . $head->pay_month . ', ' . $head->pay_year }}
</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        @page {
            margin-top: 8mm;
            margin-bottom: 10mm;
            margin-left: 5mm;
            margin-right: 5mm;
        }

        body {
            margin: 0;
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
        }

        .footer {
            position: fixed;
            left: 0;
            right: 0;
            bottom: -8mm;
            width: 100%;
        }

        .page_footer {
            width: 100%;
            border-collapse: collapse;
            font-size: 9px;
        }

        .page_footer td {
            border-top: 1px solid #A7A7A7;
            padding-top: 3px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            display: table-header-group;
        }

        tfoot {
            display: table-row-group;
        }

        tr {
            page-break-inside: avoid;
        }

        th {
            text-align: center;
        }

        tbody {
            line-height: 2mm;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        .content {
            width: 100%;
        }
    </style>
</head>
@php
    $overall_bpay = $overall_drate = $overall_dw = $overall_lv = $overall_hol = $overall_abs = $overall_ot = $overall_nd = $overall_late = $overall_adj = $overall_ecola = $overall_allow = $overall_gross = $overall_wtax = $overall_ssscon = $overall_sssmpf = $overall_phealth = $overall_pagcon = $overall_pagconmp2 = $overall_ktfequity = $overall_ktfinvestor = $overall_advances = $overall_sssloan = $overall_pagibigloan = $overall_ktfloan = $overall_figlicloan = $overall_csbiloan = $overall_cfund = $overall_egmpcloan = $overall_otherloan = $overall_insuranceflife = $overall_insurancemcard = $overall_insuranceepi = $overall_total_deductions = $overall_netpay = 0;

    $summary_group = [];
@endphp

<body>

    <div class="footer">
        <table class="page_footer">
            <tr>
                <td style="text-align: left;">
                    <b>
                        PayWise | Run date: {{ now()->format('j-F Y h:i a') }} |
                        Payroll Register Report for {{ $head->start_period }} - {{ $head->end_period }}
                    </b>
                </td>
                <td style="text-align: right;"><strong class="page-number"></strong></td>
            </tr>
        </table>
    </div>

    <div class="content">

        @foreach ($data as $key => $per_payco)
            @php
                $division_dw = $division_drate = $division_lv = $division_hol = $division_bpay = $division_abs = $division_ot = $division_nd = $division_late = $division_adj = $division_ecola = $division_allow = $division_gross = $division_wtax = $division_ssscon = $division_sssmpf = $division_phealth = $division_pagcon = $division_pagconmp2 = $division_ktfequity = $division_ktfinvestor = $division_advances = $division_sssloan = $division_pagibigloan = $division_ktfloan = $division_figlicloan = $division_csbiloan = $division_cfund = $division_egmpcloan = $division_otherloan = $division_insuranceflife = $division_insurancemcard = $division_insuranceepi = $division_total_deductions = $division_netpay = 0;

                $emp_count = 0;

            @endphp

            <table cellspacing='0' cellpadding='0' width="100%">
                {{-- HEADER --}}
                <thead>
                    <tr>
                        <th colspan="35">
                            <hr
                                style="margin-top:1mm; margin-bottom:1mm; border: none; height: 2px; background-color: black;" />
                        </th>
                    </tr>
                    <tr>
                        <th colspan="35" style="text-align:left; font-size: 18px; font-weight:bold;">
                            PAYROLL REGISTER {{ strtoupper(strtolower($head->pay_freq)) }}
                        </th>
                    </tr>
                    <tr>
                        <th colspan="35" style="text-align:left; font-size: 12px;">
                            DV FOR : &nbsp; {{ $key }}
                        </th>

                    </tr>
                    <tr>
                        <th colspan="35" style="text-align:left; font-size: 12px;">
                            For Month : &nbsp; {{ $head->pay_month }} {{ $head->pay_year }}
                        </th>
                    </tr>

                    <tr>
                        <th colspan="35">
                            <hr
                                style="margin-top:1.5mm; margin-bottom:1.5mm; border: none; height: 2px; background-color: black;" />
                        </th>
                    </tr>

                    <tr>
                        <th rowspan=3 colspan=2 valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:8px!important;
                                text-align: center;">
                            Payco /
                            Branch
                        </th>
                        <th colspan=11 bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:8px!important; text-align: center;">
                            INCOME</th>
                        <th rowspan=3 valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:8px!important; text-align: center;">
                            Gross<br />Pay</th>
                        <th valign='center' colspan=20 valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:8px!important; text-align: center;">DEDUCTIONS
                        </th>
                        <th rowspan=3 valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:8px!important; text-align: center;">NET
                            <br />Pay
                        </th>
                    </tr>
                    <tr>
                        <th colspan=3 valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:8px!important;">
                            No. Of Days
                        </th>
                        <th rowspan=2 valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:7px!important;">
                            Daily<br />Rate</th>
                        <th rowspan=2 valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:7px!important;">
                            Basic<br />Pay</th>

                        <th rowspan=2 valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:7px!important;">OT
                        </th>
                        <th rowspan=2 valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:7px!important;">ND
                        </th>
                        <th rowspan=2 valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:7px!important;">LT
                            /
                            <br />UT
                        </th>
                        <th rowspan=2 valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:7px!important;">Adj
                        </th>
                        <th colspan=2 valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:7px!important;">
                            Allowances
                        </th>
                        <th rowspan=2 valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:7px!important;">W/Tax
                        </th>
                        <th colspan=4 valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:8px!important;">
                            Premiums
                        </th>
                        <th colspan=2 valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:8px!important;">KTF
                        </th>
                        <th rowspan=2 valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:7px!important;">ADV
                        </th>
                        <th colspan=8 valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:8px!important;">
                            Loans</th>
                        <th colspan=3 valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:8px!important;">
                            Insurances
                        </th>
                        <th rowspan=2 valign='middle' bgcolor='#C0C0C0' vertical-align: middle;
                            style="border: 1px solid black; font-size:5px!important;">
                            Total<br />Deduction</th>
                    </tr>
                    <tr>
                        <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                            DW
                        </th>
                        <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                            LV
                        </th>
                        <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                            HOL
                        </th>
                        <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                            ECOLA
                        </th>
                        <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                            Other</th>
                        <th valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:5px!important;">
                            SSS</th>
                        <th valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:5px!important;">
                            SSS MPF</th>
                        <th valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:5px!important;">
                            Phil-<br />Health</th>
                        <th valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:5px!important;">
                            HDMF</th>
                        {{-- <th valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:5px!important;">
                            HDMF<br />MP2</th> --}}
                        <th valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:5px!important;">Equity</th>
                        <th valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:5px!important;">Investors
                        </th>
                        <th valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:5px!important;">SSS</th>
                        <th valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:5px!important;">
                            Pag-<br />Ibig</th>
                        <th valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:5px!important;">KTF</th>
                        <th valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:5px!important;">FigLic</th>
                        <th valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:5px!important;">CSBI</th>
                        <th valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:5px!important;">Cal Fund
                        </th>
                        <th valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:5px!important;">EGMPC</th>
                        <th valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:5px!important;">Other</th>
                        <th valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:5px!important;">FLIFE</th>
                        <th valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:5px!important;">MCard</th>
                        <th valign='middle' bgcolor='#C0C0C0'
                            style="border: 1px solid black; font-size:5px!important;">EPI</th>
                    </tr>
                </thead>

                {{-- Per Payco of Division --}}
                <tbody>
                    @foreach ($per_payco as $secondary_key => $division_emps)
                        @foreach ($division_emps as $tertiary_key => $employees)
                            <tr style="font-size: 8px; font-weight:bold; margin-top:3px; margin-bottom:3px;">
                                <td colspan=32> PAYCO: {{ $secondary_key }} | {{ $tertiary_key }}
                                </td>
                            </tr>
                            @php
                                $payco_row_count = 1;

                                $payco_dw = $payco_drate = $payco_lv = $payco_hol = $payco_bpay = $payco_abs = $payco_ot = $payco_nd = $payco_late = $payco_adj = $payco_ecola = $payco_allow = $payco_gross = $payco_wtax = $payco_ssscon = $payco_sssmpf = $payco_phealth = $payco_pagcon = $payco_pagconmp2 = $payco_ktfequity = $payco_ktfinvestor = $payco_advances = $payco_sssloan = $payco_pagibigloan = $payco_ktfloan = $payco_figlicloan = $payco_csbiloan = $payco_cfund = $payco_egmpcloan = $payco_otherloan = $payco_insuranceflife = $payco_insurancemcard = $payco_insuranceepi = $payco_total_deductions = $payco_netpay = 0;

                            @endphp

                            @foreach ($employees['employees'] as $ee)
                                @php

                                    $emp_count += 1;

                                    $payco_bpay += $ee?->bpay;
                                    $payco_abs += $ee?->absent + $ee?->sus_amt;
                                    $payco_drate += $ee?->drate;
                                    $payco_dw += $ee?->dw;
                                    $payco_lv += $ee?->leave;
                                    $payco_hol += $ee?->hol;
                                    $payco_ot += $ee?->ot;
                                    $payco_nd += $ee?->nd;
                                    $payco_late += $ee?->late + $ee?->ut;
                                    $payco_adj += $ee?->adjustment;
                                    $payco_ecola += $ee?->ecola;
                                    $payco_allow += $ee?->allowance;
                                    $payco_gross += $ee?->gross;
                                    $payco_wtax += $ee?->wtax;
                                    $payco_ssscon += $ee?->sssprem;
                                    $payco_sssmpf += $ee?->ssscontri;
                                    $payco_phealth += $ee?->phealth;
                                    $payco_pagcon += $ee?->pagcon;
                                    $payco_pagconmp2 += $ee?->pagconmp2;
                                    $payco_ktfequity += $ee?->ktfequity;
                                    $payco_ktfinvestor += $ee?->ktf_investor;
                                    $payco_advances += $ee?->advances;
                                    $payco_sssloan += $ee?->loan_sss;
                                    $payco_pagibigloan += $ee?->loan_pagibig;
                                    $payco_ktfloan += $ee?->loan_ktf;
                                    $payco_figlicloan += $ee?->loan_figlic;
                                    $payco_csbiloan += $ee?->loan_csbi;
                                    $payco_cfund += $ee?->cfund;
                                    $payco_egmpcloan += $ee?->loan_egmpc;
                                    $payco_otherloan += $ee?->loan_other;
                                    $payco_insuranceflife +=
                                        $ee?->insurance_flife_group + $ee?->insurance_flife_personal;
                                    $payco_insurancemcard += $ee?->insurance_fcare;
                                    $payco_insuranceepi += $ee?->insurance_epi;

                                    $total_deduction_of_ee =
                                        $ee?->wtax +
                                        $ee?->ssscontri +
                                        $ee?->sssprem +
                                        $ee?->pagcon +
                                        $ee?->pagconmp2 +
                                        $ee?->phealth +
                                        $ee?->ktfequity +
                                        $ee?->ktf_investor +
                                        $ee?->advances +
                                        $ee?->loan_sss +
                                        $ee?->loan_pagibig +
                                        $ee?->loan_ktf +
                                        $ee?->loan_figlic +
                                        $ee?->loan_csbi +
                                        $ee?->loan_egmpc +
                                        $ee?->loan_other +
                                        $ee?->cfund +
                                        +$ee?->insurance_epi +
                                        +$ee?->insurance_fcare +
                                        $ee?->insurance_flife_group +
                                        +$ee?->insurance_flife_personal;

                                    $payco_total_deductions += $total_deduction_of_ee;
                                    $payco_netpay += $ee?->net;
                                @endphp
                                @if ($payco_row_count % 2)
                                    <tr style='font-size:7px; background-color:#EAEDED;'>
                                    @else
                                    <tr style='font-size:7px;'>
                                @endif
                                <td width=23mm style="text-align: left;"> {{ $ee?->Wname }}</td>
                                <td width=8mm style="text-align: center;"> {{ $ee?->account_code }}</td>
                                <td width=7.5mm style="text-align: right;">
                                    {{ number_format($ee?->dw, 2) }}</td>
                                <td width=7.5mm style="text-align: right;">
                                    {{ number_format($ee?->leave, 2) }}</td>
                                <td width=7.5mm style="text-align: right;">
                                    {{ number_format($ee?->hol, 2) }}</td>
                                <td width=7.5mm style="text-align: right;">
                                    {{ number_format($ee?->drate, 2) }}</td>
                                <td width=7.5mm style="text-align: right;"> {{ number_format($ee?->bpay, 2) }}</td>

                                <td width=7.5mm style="text-align: right;"> {{ number_format($ee?->ot, 2) }}</td>
                                <td width=7.5mm style="text-align: right;"> {{ number_format($ee?->nd, 2) }}</td>
                                <td width=7.5mm style="text-align: right;">
                                    {{ number_format($ee?->late + $ee?->ut, 2) }}
                                </td>
                                <td width=7.2mm style="text-align: right;"> {{ number_format($ee?->adjustment, 2) }}
                                </td>
                                <td width=7.2mm style="text-align: right;"> {{ number_format($ee?->ecola, 2) }}
                                </td>
                                <td width=7.2mm style="text-align: right;"> {{ number_format($ee?->allowance, 2) }}
                                </td>
                                <td width=9.2mm style="text-align: right;"> {{ number_format($ee?->gross, 2) }}
                                </td>
                                <td width=7.5mm style="text-align: right;"> {{ number_format($ee?->wtax, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($ee?->sssprem, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($ee?->ssscontri, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($ee?->phealth, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;">
                                    {{ number_format($ee?->pagcon + $ee?->pagconmp2, 2) }}
                                </td>
                                {{-- <td width=7.3mm style="text-align: right;"> {{ number_format($ee?->pagconmp2, 2) }}
                            </td> --}}
                                <td width=7.3mm style="text-align: right;"> {{ number_format($ee?->ktfequity, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($ee?->ktf_investor, 2) }}
                                </td>
                                <td width=7.5mm style="text-align: right;"> {{ number_format($ee?->advances, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($ee?->loan_sss, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($ee?->loan_pagibig, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($ee?->loan_ktf, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($ee?->loan_figlic, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($ee?->loan_csbi, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($ee?->cfund, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($ee?->loan_egmpc, 2) }}
                                </td>
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($ee?->loan_other, 2) }}
                                </td>
                                <td width=7.5mm style="text-align: right;">
                                    {{ number_format($ee?->insurance_flife_group + $ee?->insurance_flife_personal, 2) }}
                                </td>
                                <td width=7.5mm style="text-align: right;">
                                    {{ number_format($ee?->insurance_fcare, 2) }}
                                </td>
                                <td width=7.5mm style="text-align: right;">
                                    {{ number_format($ee?->insurance_epi, 2) }}
                                </td>
                                <td width=7.5mm style="text-align: right;">
                                    {{ number_format($total_deduction_of_ee, 2) }}
                                </td>
                                <td width=9.2mm style="text-align: right;"> {{ number_format($ee?->net, 2) }}
                                </td>
                                </tr>

                                @php

                                    $payco_row_count += 1;

                                @endphp
                            @endforeach
                            {{--  TOTAL FOR PAYCO --}}
                            <tr
                                style='margin-top:1.5px; margin-bottom: 1.5px; border-top:1px solid black; font-size:7px; font-weight:bold;'>
                                <td width=31mm colspan=2 style="text-align: left;">&nbsp; TOTAL: &nbsp;</td>
                                <td width=7.5mm style="text-align: right;">
                                    {{ number_format($payco_dw, 2) }}</td>
                                <td width=7.5mm style="text-align: right;">
                                    {{ number_format($payco_lv, 2) }}</td>
                                <td width=7.5mm style="text-align: right;">
                                    {{ number_format($payco_hol, 2) }}</td>
                                <td width=7.5mm style="text-align: right;">
                                    {{ number_format($payco_drate, 2) }}</td>
                                <td width=7.5mm style="text-align: right;"> {{ number_format($payco_bpay, 2) }}</td>
                                <td width=7.5mm style="text-align: right;"> {{ number_format($payco_ot, 2) }}</td>
                                <td width=7.5mm style="text-align: right;"> {{ number_format($payco_nd, 2) }}</td>
                                <td width=7.5mm style="text-align: right;"> {{ number_format($payco_late, 2) }}
                                </td>
                                <td width=7.2mm style="text-align: right;"> {{ number_format($payco_adj, 2) }}
                                </td>
                                <td width=7.2mm style="text-align: right;"> {{ number_format($payco_ecola, 2) }}
                                </td>
                                <td width=7.2mm style="text-align: right;"> {{ number_format($payco_allow, 2) }}
                                </td>
                                <td width=9.2mm style="text-align: right;"> {{ number_format($payco_gross, 2) }}
                                </td>
                                <td width=7.5mm style="text-align: right;"> {{ number_format($payco_wtax, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($payco_ssscon, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($payco_sssmpf, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($payco_phealth, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;">
                                    {{ number_format($payco_pagcon + $payco_pagconmp2, 2) }}
                                </td>
                                {{-- <td width=7.3mm style="text-align: right;"> {{ number_format($payco_pagconmp2, 2) }}
                            </td> --}}
                                <td width=7.3mm style="text-align: right;"> {{ number_format($payco_ktfequity, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($payco_ktfinvestor, 2) }}
                                </td>
                                <td width=7.5mm style="text-align: right;"> {{ number_format($payco_advances, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($payco_sssloan, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($payco_pagibigloan, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($payco_ktfloan, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($payco_figlicloan, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($payco_csbiloan, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($payco_cfund, 2) }}
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($payco_egmpcloan, 2) }}
                                </td>
                                </td>
                                <td width=7.3mm style="text-align: right;"> {{ number_format($payco_otherloan, 2) }}
                                </td>
                                <td width=7.5mm style="text-align: right;">
                                    {{ number_format($payco_insuranceflife, 2) }}
                                </td>
                                <td width=7.5mm style="text-align: right;">
                                    {{ number_format($payco_insurancemcard, 2) }}
                                </td>
                                <td width=7.5mm style="text-align: right;">
                                    {{ number_format($payco_insuranceepi, 2) }}
                                </td>
                                <td width=7.5mm style="text-align: right;">
                                    {{ number_format($payco_total_deductions, 2) }}
                                </td>
                                <td width=9.2mm style="text-align: right;"> {{ number_format($payco_netpay, 2) }}
                                </td>
                            </tr>
                            @php

                                $division_bpay += $payco_bpay;
                                $division_abs += $payco_abs;
                                $division_ot += $payco_ot;
                                $division_nd += $payco_nd;
                                $division_dw += $payco_dw;
                                $division_lv += $payco_lv;
                                $division_hol += $payco_hol;
                                $division_drate += $payco_drate;
                                $division_late += $payco_late;
                                $division_adj += $payco_adj;
                                $division_ecola += $payco_ecola;
                                $division_allow += $payco_allow;
                                $division_gross += $payco_gross;
                                $division_wtax += $payco_wtax;
                                $division_ssscon += $payco_ssscon;
                                $division_sssmpf += $payco_sssmpf;
                                $division_phealth += $payco_phealth;
                                $division_pagcon += $payco_pagcon;
                                $division_pagconmp2 += $payco_pagconmp2;
                                $division_ktfequity += $payco_ktfequity;
                                $division_ktfinvestor += $payco_ktfinvestor;
                                $division_advances += $payco_advances;
                                $division_sssloan += $payco_sssloan;
                                $division_pagibigloan += $payco_pagibigloan;
                                $division_ktfloan += $payco_ktfloan;
                                $division_figlicloan += $payco_figlicloan;
                                $division_csbiloan += $payco_csbiloan;
                                $division_cfund += $payco_cfund;
                                $division_egmpcloan += $payco_egmpcloan;
                                $division_otherloan += $payco_otherloan;
                                $division_insuranceflife += $payco_insuranceflife;
                                $division_insurancemcard += $payco_insurancemcard;
                                $division_insuranceepi += $payco_insuranceepi;
                                $division_total_deductions += $payco_total_deductions;
                                $division_netpay += $payco_netpay;

                            @endphp
                        @endforeach
                    @endforeach
                    {{-- TOTAL FOR PAYCO --}}

                    @php
                        $summary_group[] = (object) [
                            'division' => $key,
                            'no_emp' => $emp_count,
                            'basic_pay' => $division_bpay,
                            'absent' => $division_abs,
                            'drate' => $division_drate,
                            'dw' => $division_dw,
                            'lv' => $division_lv,
                            'hol' => $division_hol,
                            'ot' => $division_ot,
                            'nd' => $division_nd,
                            'late' => $division_late,
                            'adjustment' => $division_adj,
                            'ecola' => $division_ecola,
                            'other' => $division_allow,
                            'gross' => $division_gross,
                            'wtax' => $division_wtax,
                            'sss' => $division_ssscon,
                            'sssmpf' => $division_sssmpf,
                            'philhealth' => $division_phealth,
                            'pagcon' => $division_pagcon,
                            'pagconmp2' => $division_pagconmp2,
                            'equity' => $division_ktfequity,
                            'investors' => $division_ktfinvestor,
                            'advances' => $division_advances,
                            'sssloan' => $division_sssloan,
                            'pagibigloan' => $division_pagibigloan,
                            'ktfloan' => $division_ktfloan,
                            'figlicloan' => $division_figlicloan,
                            'csbiloan' => $division_csbiloan,
                            'calamityfund' => $division_cfund,
                            'egmpcloan' => $division_egmpcloan,
                            'otherloan' => $division_otherloan,
                            'flife' => $division_insuranceflife,
                            'mcard' => $division_insurancemcard,
                            'epi' => $division_insuranceepi,
                            'total_deduction' => $division_total_deductions,
                            'net_pay' => $division_netpay,
                        ];

                    @endphp
                    <tr
                        style='margin-top:1.5px; margin-bottom: 1.5px; border-top:1px solid black; border-bottom:1px solid black; font-size:7px; font-weight:bold;'>
                        <td width=31mm colspan=2 style="text-align: left;">&nbsp; GRAND TOTAL: &nbsp;</td>
                        <td width=7.5mm style="text-align: right;">
                            {{ number_format($division_dw, 2) }}</td>
                        <td width=7.5mm style="text-align: right;">
                            {{ number_format($division_lv, 2) }}</td>
                        <td width=7.5mm style="text-align: right;">
                            {{ number_format($division_hol, 2) }}</td>
                        <td width=7.5mm style="text-align: right;">
                            {{ number_format($division_drate, 2) }}</td>
                        <td width=7.5mm style="text-align: right;"> {{ number_format($division_bpay, 2) }}</td>

                        <td width=7.5mm style="text-align: right;"> {{ number_format($division_ot, 2) }}</td>
                        <td width=7.5mm style="text-align: right;"> {{ number_format($division_nd, 2) }}</td>
                        <td width=7.5mm style="text-align: right;"> {{ number_format($division_late, 2) }}
                        </td>
                        <td width=7.2mm style="text-align: right;"> {{ number_format($division_adj, 2) }}
                        </td>
                        <td width=7.2mm style="text-align: right;"> {{ number_format($division_ecola, 2) }}
                        </td>
                        <td width=7.2mm style="text-align: right;"> {{ number_format($division_allow, 2) }}
                        </td>
                        <td width=9.2mm style="text-align: right;"> {{ number_format($division_gross, 2) }}
                        </td>
                        <td width=7.5mm style="text-align: right;"> {{ number_format($division_wtax, 2) }}
                        </td>
                        <td width=7.3mm style="text-align: right;"> {{ number_format($division_ssscon, 2) }}
                        </td>
                        <td width=7.3mm style="text-align: right;"> {{ number_format($division_sssmpf, 2) }}
                        </td>
                        <td width=7.3mm style="text-align: right;"> {{ number_format($division_phealth, 2) }}
                        </td>
                        <td width=7.3mm style="text-align: right;">
                            {{ number_format($division_pagcon + $division_pagconmp2, 2) }}
                        </td>
                        {{-- <td width=7.3mm style="text-align: right;"> {{ number_format($division_pagconmp2, 2) }}
                        </td> --}}
                        <td width=7.3mm style="text-align: right;"> {{ number_format($division_ktfequity, 2) }}
                        </td>
                        <td width=7.3mm style="text-align: right;"> {{ number_format($division_ktfinvestor, 2) }}
                        </td>
                        <td width=7.5mm style="text-align: right;"> {{ number_format($division_advances, 2) }}
                        </td>
                        <td width=7.3mm style="text-align: right;"> {{ number_format($division_sssloan, 2) }}
                        </td>
                        <td width=7.3mm style="text-align: right;"> {{ number_format($division_pagibigloan, 2) }}
                        </td>
                        <td width=7.3mm style="text-align: right;"> {{ number_format($division_ktfloan, 2) }}
                        </td>
                        <td width=7.3mm style="text-align: right;"> {{ number_format($division_figlicloan, 2) }}
                        </td>
                        <td width=7.3mm style="text-align: right;"> {{ number_format($division_csbiloan, 2) }}
                        </td>
                        <td width=7.3mm style="text-align: right;"> {{ number_format($division_cfund, 2) }}
                        </td>
                        <td width=7.3mm style="text-align: right;"> {{ number_format($division_egmpcloan, 2) }}
                        </td>
                        <td width=7.3mm style="text-align: right;"> {{ number_format($division_otherloan, 2) }}
                        </td>
                        <td width=7.5mm style="text-align: right;">
                            {{ number_format($division_insuranceflife, 2) }}
                        </td>
                        <td width=7.5mm style="text-align: right;">
                            {{ number_format($division_insurancemcard, 2) }}
                        </td>
                        <td width=7.5mm style="text-align: right;"> {{ number_format($division_insuranceepi, 2) }}
                        </td>
                        <td width=7.5mm style="text-align: right;">
                            {{ number_format($division_total_deductions, 2) }}
                        </td>
                        <td width=9.2mm style="text-align: right;"> {{ number_format($division_netpay, 2) }}
                        </td>
                    </tr>
                </tbody>
            </table>

            <div style="page-break-after: always;"></div>
        @endforeach

        <table cellspacing='0' cellpadding='0' width="100%">
            {{-- HEADER --}}
            <thead>
                <tr>
                    <th colspan="33">
                        <hr
                            style="margin-top:1mm; margin-bottom:1mm; border: none; height: 2px; background-color: black;" />
                    </th>
                </tr>
                <tr>
                    <th colspan="33" style="text-align:left; font-size: 18px; font-weight:bold;">
                        PAYROLL REGISTER {{ strtoupper(strtolower($head->pay_freq)) }} SUMMARY
                    </th>
                </tr>

                <tr>
                    <th colspan="33" style="text-align:left; font-size: 12px;">
                        For Month : &nbsp; {{ $head->pay_month }} {{ $head->pay_year }}
                    </th>
                </tr>

                <tr>
                    <th colspan="33">
                        <hr
                            style="margin-top:1.5mm; margin-bottom:1.5mm; border: none; height: 2px; background-color: black;" />
                    </th>
                </tr>

                <tr>
                    <th rowspan=3 colspan=1 valign='middle' bgcolor='#C0C0C0'
                        style="border: 1px solid black; font-size:8px!important;
                                text-align: center;">
                        DV For
                    </th>
                    <th rowspan=3 colspan=1 valign='middle' bgcolor='#C0C0C0'
                        style="border: 1px solid black; font-size:8px!important;
                                text-align: center;">
                        No. Emp
                    </th>
                    <th colspan=8 bgcolor='#C0C0C0'
                        style="border: 1px solid black; font-size:8px!important; text-align: center;">
                        INCOME</th>
                    <th rowspan=3 valign='middle' bgcolor='#C0C0C0'
                        style="border: 1px solid black; font-size:8px!important; text-align: center;">
                        Gross<br />Pay</th>
                    <th valign='center' colspan=21 valign='middle' bgcolor='#C0C0C0'
                        style="border: 1px solid black; font-size:8px!important; text-align: center;">DEDUCTIONS
                    </th>
                    <th rowspan=3 valign='middle' bgcolor='#C0C0C0'
                        style="border: 1px solid black; font-size:8px!important; text-align: center;">NET
                        <br />Pay
                    </th>
                </tr>
                <tr>
                    <th rowspan=2 valign='middle' bgcolor='#C0C0C0'
                        style="border: 1px solid black; font-size:7px!important;">
                        Basic<br />Pay</th>
                    <th rowspan=2 valign='middle' bgcolor='#C0C0C0'
                        style="border: 1px solid black; font-size:7px!important;">Abs /
                        <br />Susp
                    </th>
                    <th rowspan=2 valign='middle' bgcolor='#C0C0C0'
                        style="border: 1px solid black; font-size:7px!important;">OT
                    </th>
                    <th rowspan=2 valign='middle' bgcolor='#C0C0C0'
                        style="border: 1px solid black; font-size:7px!important;">ND
                    </th>
                    <th rowspan=2 valign='middle' bgcolor='#C0C0C0'
                        style="border: 1px solid black; font-size:7px!important;">LT
                        /
                        <br />UT
                    </th>
                    <th rowspan=2 valign='middle' bgcolor='#C0C0C0'
                        style="border: 1px solid black; font-size:7px!important;">Adj
                    </th>
                    <th colspan=2 valign='middle' bgcolor='#C0C0C0'
                        style="border: 1px solid black; font-size:7px!important;">
                        Allowances
                    </th>
                    <th rowspan=2 valign='middle' bgcolor='#C0C0C0'
                        style="border: 1px solid black; font-size:7px!important;">W/Tax
                    </th>
                    <th colspan=5 valign='middle' bgcolor='#C0C0C0'
                        style="border: 1px solid black; font-size:8px!important;">
                        Premiums
                    </th>
                    <th colspan=2 valign='middle' bgcolor='#C0C0C0'
                        style="border: 1px solid black; font-size:8px!important;">KTF
                    </th>
                    <th rowspan=2 valign='middle' bgcolor='#C0C0C0'
                        style="border: 1px solid black; font-size:7px!important;">ADV
                    </th>
                    <th colspan=8 valign='middle' bgcolor='#C0C0C0'
                        style="border: 1px solid black; font-size:8px!important;">
                        Loans</th>
                    <th colspan=3 valign='middle' bgcolor='#C0C0C0'
                        style="border: 1px solid black; font-size:8px!important;">
                        Insurances
                    </th>
                    <th rowspan=2 valign='middle' bgcolor='#C0C0C0' vertical-align: middle;
                        style="border: 1px solid black; font-size:5px!important;">
                        Total<br />Deduction</th>
                </tr>
                <tr>

                    <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                        ECOLA
                    </th>
                    <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                        Other</th>
                    <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                        SSS</th>
                    <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                        SSS MPF</th>
                    <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                        Phil-<br />Health</th>
                    <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                        HDMF<br />Contri</th>
                    <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                        HDMF<br />MP2</th>
                    <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                        Equity</th>
                    <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                        Investors
                    </th>
                    <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                        SSS</th>
                    <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                        Pag-<br />Ibig</th>
                    <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                        KTF</th>
                    <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                        FigLic</th>
                    <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                        CSBI</th>
                    <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                        Cal Fund
                    </th>
                    <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                        EGMPC</th>
                    <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                        Other</th>
                    <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                        FLIFE</th>
                    <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                        MCard</th>
                    <th valign='middle' bgcolor='#C0C0C0' style="border: 1px solid black; font-size:5px!important;">
                        EPI</th>
                </tr>
            </thead>


            <tbody>
                @php
                    $row_count_division = 1;

                    $summary_empcount = $summary_bpay = $summary_abs = $summary_ot = $summary_nd = $summary_late = $summary_adj = $summary_ecola = $summary_allow = $summary_gross = $summary_wtax = $summary_ssscon = $summary_sssmpf = $summary_phealth = $summary_pagcon = $summary_pagconmp2 = $summary_ktfequity = $summary_ktfinvestor = $summary_advances = $summary_sssloan = $summary_pagibigloan = $summary_ktfloan = $summary_figlicloan = $summary_csbiloan = $summary_cfund = $summary_egmpcloan = $summary_otherloan = $summary_insuranceflife = $summary_insurancemcard = $summary_insuranceepi = $summary_total_deductions = $summary_netpay = 0;
                @endphp
                @foreach ($summary_group as $summ)
                    @php
                        $summary_empcount += $summ->no_emp;
                        $summary_bpay += $summ->basic_pay;
                        $summary_abs += $summ->absent;
                        $summary_ot += $summ->ot;
                        $summary_nd += $summ->nd;
                        $summary_late += $summ->late;
                        $summary_adj += $summ->adjustment;
                        $summary_ecola += $summ->ecola;
                        $summary_allow += $summ->other;
                        $summary_gross += $summ->gross;
                        $summary_wtax += $summ->wtax;
                        $summary_ssscon += $summ->sss;
                        $summary_sssmpf += $summ->sssmpf;
                        $summary_phealth += $summ->philhealth;
                        $summary_pagcon += $summ->pagcon;
                        $summary_pagconmp2 += $summ->pagconmp2;
                        $summary_ktfequity += $summ->equity;
                        $summary_ktfinvestor += $summ->investors;
                        $summary_advances += $summ->advances;
                        $summary_sssloan += $summ->sssloan;
                        $summary_pagibigloan += $summ->pagibigloan;
                        $summary_ktfloan += $summ->ktfloan;
                        $summary_figlicloan += $summ->figlicloan;
                        $summary_csbiloan += $summ->csbiloan;
                        $summary_cfund += $summ->calamityfund;
                        $summary_egmpcloan += $summ->egmpcloan;
                        $summary_otherloan += $summ->otherloan;
                        $summary_insuranceflife += $summ->flife;
                        $summary_insurancemcard += $summ->mcard;
                        $summary_insuranceepi += $summ->epi;
                        $summary_total_deductions += $summ->total_deduction;
                        $summary_netpay += $summ->net_pay;

                    @endphp

                    @if ($row_count_division % 2)
                        <tr style='font-size:6px; background-color:#EAEDED;'>
                        @else
                        <tr style='font-size:6px;'>
                    @endif
                    <td width=23mm style="text-align: left;"> {{ $summ->division }}</td>
                    <td width=8mm style="text-align: center;"> {{ $summ->no_emp }}</td>
                    <td width=7.5mm style="text-align: right;"> {{ number_format($summ->basic_pay, 2) }}</td>
                    <td width=7.5mm style="text-align: right;">
                        {{ number_format($summ->absent, 2) }}</td>
                    <td width=7.5mm style="text-align: right;"> {{ number_format($summ->ot, 2) }}</td>
                    <td width=7.5mm style="text-align: right;"> {{ number_format($summ->nd, 2) }}</td>
                    <td width=7.5mm style="text-align: right;">
                        {{ number_format($summ->late, 2) }}
                    </td>
                    <td width=7.2mm style="text-align: right;"> {{ number_format($summ->adjustment, 2) }}
                    </td>
                    <td width=7.2mm style="text-align: right;"> {{ number_format($summ->ecola, 2) }}
                    </td>
                    <td width=7.2mm style="text-align: right;"> {{ number_format($summ->other, 2) }}
                    </td>
                    <td width=9.2mm style="text-align: right;"> {{ number_format($summ->gross, 2) }}
                    </td>
                    <td width=7.5mm style="text-align: right;"> {{ number_format($summ->wtax, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summ->sss, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summ->sssmpf, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summ->philhealth, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summ->pagcon, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summ->pagconmp2, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summ->equity, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summ->investors, 2) }}
                    </td>
                    <td width=7.5mm style="text-align: right;"> {{ number_format($summ->advances, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summ->sssloan, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summ->pagibigloan, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summ->ktfloan, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summ->figlicloan, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summ->csbiloan, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summ->calamityfund, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summ->egmpcloan, 2) }}
                    </td>
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summ->otherloan, 2) }}
                    </td>
                    <td width=7.5mm style="text-align: right;">
                        {{ number_format($summ->flife, 2) }}
                    </td>
                    <td width=7.5mm style="text-align: right;">
                        {{ number_format($summ->mcard, 2) }}
                    </td>
                    <td width=7.5mm style="text-align: right;"> {{ number_format($summ->epi, 2) }}
                    </td>
                    <td width=7.5mm style="text-align: right;">
                        {{ number_format($summ->total_deduction, 2) }}
                    </td>
                    <td width=9.2mm style="text-align: right;"> {{ number_format($summ->net_pay, 2) }}
                    </td>
                    </tr>

                    @php
                        $row_count_division += 1;
                    @endphp
                @endforeach


                <tr
                    style='margin-top:1.5px; margin-bottom: 1.5px; border-top:1px solid black; border-bottom:1px solid black; font-size:6px; font-weight:bold;'>
                    <td width=23mm colspan=1 style="text-align: left;">&nbsp;GRAND TOTAL:&nbsp;</td>
                    <td width=7.5mm style="text-align: right;"> {{ number_format($summary_empcount, 2) }}</td>
                    <td width=7.5mm style="text-align: right;"> {{ number_format($summary_bpay, 2) }}</td>
                    <td width=7.5mm style="text-align: right;">
                        {{ number_format($summary_abs, 2) }}</td>
                    <td width=7.5mm style="text-align: right;"> {{ number_format($summary_ot, 2) }}</td>
                    <td width=7.5mm style="text-align: right;"> {{ number_format($summary_nd, 2) }}</td>
                    <td width=7.5mm style="text-align: right;"> {{ number_format($summary_late, 2) }}
                    </td>
                    <td width=7.2mm style="text-align: right;"> {{ number_format($summary_adj, 2) }}
                    </td>
                    <td width=7.2mm style="text-align: right;"> {{ number_format($summary_ecola, 2) }}
                    </td>
                    <td width=7.2mm style="text-align: right;"> {{ number_format($summary_allow, 2) }}
                    </td>
                    <td width=9.2mm style="text-align: right;"> {{ number_format($summary_gross, 2) }}
                    </td>
                    <td width=7.5mm style="text-align: right;"> {{ number_format($summary_wtax, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summary_ssscon, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summary_sssmpf, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summary_phealth, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summary_pagcon, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summary_pagconmp2, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summary_ktfequity, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summary_ktfinvestor, 2) }}
                    </td>
                    <td width=7.5mm style="text-align: right;"> {{ number_format($summary_advances, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summary_sssloan, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summary_pagibigloan, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summary_ktfloan, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summary_figlicloan, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summary_csbiloan, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summary_cfund, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summary_egmpcloan, 2) }}
                    </td>
                    <td width=7.3mm style="text-align: right;"> {{ number_format($summary_otherloan, 2) }}
                    </td>
                    <td width=7.5mm style="text-align: right;">
                        {{ number_format($summary_insuranceflife, 2) }}
                    </td>
                    <td width=7.5mm style="text-align: right;">
                        {{ number_format($summary_insurancemcard, 2) }}
                    </td>
                    <td width=7.5mm style="text-align: right;"> {{ number_format($summary_insuranceepi, 2) }}
                    </td>
                    <td width=7.5mm style="text-align: right;">
                        {{ number_format($summary_total_deductions, 2) }}
                    </td>
                    <td width=9.2mm style="text-align: right;"> {{ number_format($summary_netpay, 2) }}
                    </td>
                </tr>

            </tbody>
        </table>
    </div>

</body>

</html>
