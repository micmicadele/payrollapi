<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>
    Withholding Tax Monthly Report {{ $header->pay_month }} {{ $header->pay_year }}
</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 15px 0px;
        }

        ` body {
            font-family: Arial, sans-serif;
            text-align: center;
            margin: 0;
            padding: 0;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        th {
            border: #000 solid 1px;
            font-size: 12px;
            font-weight: bold;
            padding: 1mm;
        }

        td {
            padding: 2px;
        }

        footer {
            position: fixed;
            left: 0px;
            right: 0px;
            bottom: 0px;
        }
    </style>
</head>

<body>
    <page>
        <header style="margin: 5mm;">
            <div class="text-left" style="line-height:1.4; width: 100%; border-bottom: 1px solid #000;">
                <span style="font-size:15px; font-weight:bold;">Withholding Tax Report</span> <br />
                <span
                    style="font-size: 12px;">{{ $header->type == 'annual' ? 'Year ' . $header->pay_year : 'Month of ' . $header->pay_month . ' - ' . $header->pay_year }}</span>
            </div>
        </header>


        {{-- Table --}}
        <div style="width:270mm;">
            <table style="width: 100%; margin-left: 5mm; margin-right: 5mm;">

                @php
                    //per payco initial
                    $total_gross_all = 0;
                    $total_ot_all = 0;
                    $total_others_all = 0;
                    $total_taxable_all = 0;
                    $total_wtax_all = 0;

                    $row_page_count = 6;

                    $current_payco = 0;
                @endphp
                @foreach ($data as $paying_company => $payco)
                    @php
                        $current_payco += 1;
                        $row_page_count += 1;

                        //per payco initial
                        $total_gross_payco = 0;
                        $total_ot_payco = 0;
                        $total_others_payco = 0;
                        $total_taxable_payco = 0;
                        $total_wtax_payco = 0;
                    @endphp
                    @if ($row_page_count >= 27)
                        @php

                            $row_page_count = 6;
                        @endphp
                        @include('Reports.WithholdingTax.components.break_page_remittance', [
                            'is_payco' => false,
                        ])
                    @endif
                    <tr>
                        <td width=100% colspan="7"
                            style="text-align: left; font-style:italic; font-weight:bold; font-size:12px;">Paying
                            company:
                            {{ $paying_company }}</td>
                    </tr>
                    <tr>
                        <th style="width: 4%; text-align:center;">No</th>
                        <th style="width: 23%; text-align:center;">Name</th>
                        {{-- <th style="width: 7%; text-align:center;">Salary</th>
                        <th style="width: 10%; text-align:center;">T.I.N</th>
                        <th style="width: 7%; text-align:center;">Exemp Code</th> --}}
                        <th style="width: 14.8%; text-align:center;">Gross</th>
                        <th style="width: 14.8%; text-align:center;">O.T Pay & N.D Pay</th>
                        <th style="width: 14.8%%; text-align:center;">Mandatory Government Contributions</th>
                        <th style="width: 14.8%%; text-align:center;">Taxable</th>
                        <th style="width: 14.8%%; text-align:center;">Wtax</th>
                    </tr>
                    @foreach ($payco as $division => $divi)
                        <tr style="font-size:11px;">
                            <td width=100% colspan="7"
                                style="text-align: left; font-style:italic; font-weight:bold;">
                                Division:
                                {{ $division }}
                            </td>
                        </tr>
                        @php
                            $row_page_count += 1;
                            $row = 1;
                        @endphp
                        @if ($row_page_count >= 27)
                            @php

                                $row_page_count = 6;
                            @endphp
                            @include('Reports.WithholdingTax.components.break_page_remittance', [
                                'is_payco' => false,
                            ])
                        @endif
                        @foreach ($divi as $employee)
                            @php

                                $row_page_count += 1;
                            @endphp
                            @if ($row_page_count >= 27)
                                @php

                                    $row_page_count = 6;
                                @endphp
                                @include('Reports.WithholdingTax.components.break_page_remittance', [
                                    'is_payco' => false,
                                ])
                            @endif

                            {{-- if erem = 'inactive' turn row text to red --}}
                            <tr style="font-size:11px;" @if (strtolower(trim($employee->eRem)) == 'inactive') class="text-danger" @endif>
                                <td style="text-align: center;">{{ $row++ }}.</td>
                                {{-- add separate date if inactive --}}
                                @php
                                    $separation = date(
                                        'Y-m-d',
                                        strtotime(str_replace([':AM', ':PM'], '', $employee->separatedate)),
                                    );

                                    $dhired = date(
                                        'Y-m-d',
                                        strtotime(str_replace([':AM', ':PM'], '', $employee->dateHired)),
                                    );
                                @endphp

                                <td style="text-align: left;">{{ $employee->EmpName }} -
                                    {{ '(' . ($dhired == '1900-01-01' ? 'Not Defined' : $dhired) . ')' }}
                                    {{ strtolower(trim($employee->eRem)) == 'inactive' ? 'to (' . ($separation == '1900-01-01' ? 'Not Defined' : $separation) . ')' : '' }}
                                </td>
                                {{-- <td style="text-align: right; padding-right: 1.5mm">
                                    {{ number_format($employee->BSAmt, 2) }}
                                </td>
                                <td style="text-align: center;">{{ $employee->TIN }}</td>
                                <td style="text-align: center;">{{ $employee->ExempCode }}</td> --}}
                                <td style="text-align: right; padding-right: 1.5mm">
                                    {{ number_format($employee->GrossIncome, 2) }}
                                </td>
                                <td style="text-align: right; padding-right: 1.5mm">
                                    {{ number_format($employee->OvertimePay, 2) }}
                                </td>
                                <td style="text-align: right; padding-right: 1.5mm">
                                    {{ number_format($employee->ToDeductOnGross, 2) }}
                                </td>
                                <td style="text-align: right; padding-right: 1.5mm">
                                    {{ number_format($employee->TaxableCompensation, 2) }}
                                </td>
                                <td style="text-align: right; padding-right: 1.5mm">
                                    {{ number_format($employee->TaxDeducted, 2) }}
                                </td>
                            </tr>
                        @endforeach

                        @php
                            $row_page_count += 1;
                            $total_gross = $divi->sum('GrossIncome');
                            $total_ot = $divi->sum('OvertimePay');
                            $total_others = $divi->sum('ToDeductOnGross');
                            $total_taxable = $divi->sum('TaxableCompensation');
                            $total_wtax = $divi->sum('TaxDeducted');

                            $total_gross_payco += $total_gross;
                            $total_ot_payco += $total_ot;
                            $total_others_payco += $total_others;
                            $total_taxable_payco += $total_taxable;
                            $total_wtax_payco += $total_wtax;
                        @endphp
                        @if ($row_page_count >= 27)
                            @php

                                $row_page_count = 6;
                            @endphp
                            @include('Reports.WithholdingTax.components.break_page_remittance', [
                                'is_payco' => false,
                            ])
                        @endif
                        <tr style="font-size:11px; font-weight:bold;">
                            <td colspan="2" style="text-align: left; font-style:italic; font-weight:bold;">Total for
                                (Division)
                                {{ $division }}</td>
                            <td style="text-align: right; padding-right: 1.5mm; border-top: 1px solid #000;">
                                {{ number_format($total_gross, 2) }}
                            </td>
                            <td style="text-align: right; padding-right: 1.5mm; border-top: 1px solid #000;">
                                {{ number_format($total_ot, 2) }}
                            </td>
                            <td style="text-align: right; padding-right: 1.5mm; border-top: 1px solid #000;">
                                {{ number_format($total_others, 2) }}
                            </td>
                            <td style="text-align: right; padding-right: 1.5mm; border-top: 1px solid #000;">
                                {{ number_format($total_taxable, 2) }}
                            </td>
                            <td style="text-align: right; padding-right: 1.5mm; border-top: 1px solid #000;">
                                {{ number_format($total_wtax, 2) }}
                            </td>
                        </tr>

                        @endphp
                    @endforeach

                    @php
                        $row_page_count += 1;
                        $total_gross_all += $total_gross_payco;
                        $total_ot_all += $total_ot_payco;
                        $total_others_all += $total_others_payco;
                        $total_taxable_all += $total_taxable_payco;
                        $total_wtax_all += $total_wtax_payco;
                    @endphp
                    @if ($row_page_count >= 27)
                        @php

                            $row_page_count = 6;
                        @endphp
                        @include('Reports.WithholdingTax.components.break_page_remittance', [
                            'is_payco' => false,
                        ])
                    @endif
                    <tr style="font-size:11px; font-weight:bold">
                        <td colspan="2" style="text-align: left; font-style:italic; font-weight:bold;">Total for
                            (PayCo)
                            {{ $paying_company }}</td>
                        <td style="text-align: right; padding-right: 1.5mm; border-top: 1px solid #000;">
                            {{ number_format($total_gross_payco, 2) }}
                        </td>
                        <td style="text-align: right; padding-right: 1.5mm; border-top: 1px solid #000;">
                            {{ number_format($total_ot_payco, 2) }}
                        </td>
                        <td style="text-align: right; padding-right: 1.5mm; border-top: 1px solid #000;">
                            {{ number_format($total_others_payco, 2) }}
                        </td>
                        <td style="text-align: right; padding-right: 1.5mm; border-top: 1px solid #000;">
                            {{ number_format($total_taxable_payco, 2) }}
                        </td>
                        <td style="text-align: right; padding-right: 1.5mm; border-top: 1px solid #000;">
                            {{ number_format($total_wtax_payco, 2) }}
                        </td>
                    </tr>

                    @if (count($data) > 1 && $current_payco < count($data))
                        @php

                            $row_page_count = 6;
                        @endphp
                        @include('Reports.WithholdingTax.components.break_page_remittance', [
                            'is_payco' => true,
                        ])
                    @endif
                @endforeach
                @php
                    $row_page_count += 1;
                @endphp
                {{ $row_page_count }}
                @if ($row_page_count >= 27)
                    @php

                        $row_page_count = 6;
                    @endphp
                    @include('Reports.WithholdingTax.components.break_page_remittance', [
                        'is_payco' => false,
                    ])
                @endif

                <tr style="font-size:11px; font-weight:bold">
                    <td colspan="2" style="text-align: left; font-style:italic; font-weight:bold;">Grand Total</td>
                    <td style="text-align: right; padding-right: 1.5mm; border-top: 1px solid #000;">
                        {{ number_format($total_gross_all, 2) }}
                    </td>
                    <td style="text-align: right; padding-right: 1.5mm; border-top: 1px solid #000;">
                        {{ number_format($total_ot_all, 2) }}
                    </td>
                    <td style="text-align: right; padding-right: 1.5mm; border-top: 1px solid #000;">
                        {{ number_format($total_others_all, 2) }}
                    </td>
                    <td style="text-align: right; padding-right: 1.5mm; border-top: 1px solid #000;">
                        {{ number_format($total_taxable_all, 2) }}
                    </td>
                    <td style="text-align: right; padding-right: 1.5mm; border-top: 1px solid #000;">
                        {{ number_format($total_wtax_all, 2) }}
                    </td>
                </tr>
            </table>
        </div>

        <footer style="width:270mm; margin-left: 5mm; margin-right: 5mm;">
            <table class='page_footer' style='width: 100%;'>
                <tr style="border-top: solid 1px #A7A7A7;">
                    <td style='text-align: left; width: 75%; font-size:9px;'><b> Payroll V2 | Run
                            date:<?php echo date('j-F Y h:i a'); ?> | Withholding Tax Monthly Report
                            {{ $header->pay_month }} {{ $header->pay_year }}
                        </b>
                    </td>
                    <td style='text-align: right; width: 25%; font-size:9px;'><strong class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>
    </page>
</body>

</html>
