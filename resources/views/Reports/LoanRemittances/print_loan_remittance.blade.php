<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>LOAN REMITTANCES - {{ trim($params->LoanType['LoanType']) }}</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 70px 25px;
        }

        body {
            font-family: Arial, sans-serif;
            text-align: center;
            margin: 0;
            padding: 0;
        }

        header {
            position: fixed;
            top: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        footer {
            position: fixed;
            left: 0px;
            right: 0px;

        }

        .signatory-footer {
            bottom: 0px;
            height: 50px;
        }

        .non-signatory-footer {
            height: 0px;
            bottom: -30px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>
@php
    $totals = [];
    $curr_pos = '';
    $curr_row_pos = 0;
    $max_allowed_row_per_page = 38;
@endphp

<body>
    @foreach ($data as $payco => $division)
        @php
            $curr_pos = $payco;
            $curr_row_pos += 1;
        @endphp
        <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

            <header>
                <div
                    style='text-align:left; position:absolute; width:205mm; height:3mm; left:3mm; top:0mm; border:solid 0px;'>
                    <img style="margin: 5px;" src='eg_logo.png' height=110 width=350 />
                </div>
                <div
                    style='text-align:left; position:absolute; width:205mm; height:5mm; left:0mm; top:25mm; border:solid 0px;'>
                    <b style="font-size:20px;">Remittance of {{ trim($params->LoanType['LoanType']) }} Loans</b>
                    <hr
                        style="margin-top:0mm; margin-bottom:0mm; border: none;
                    height: 1px;
                    background-color: black;" />
                    <b style="margin-top:0mm; font-size:17px;">For the month of
                        {{ trim($params->pay_month) . ' ' . $params->pay_year }}</b>
                </div>

            </header>

            <div id="table-container" style="position: relative; top:25mm; bottom:0mm; width:205mm; ">
                <table style='width:100%; font-size: 12px;'>
                    <tr>
                        <th width="10%"
                            style="border: 1px solid #7e7e7e; height:2mm; text-align:center; color:#222222;">
                            <b>ACCOUNT CODE</b>
                        </th>
                        <th width="40%"
                            style="border: 1px solid #7e7e7e;height:2mm; text-align:center; color:#222222;">
                            <b>NAME</b>
                        </th>
                        <th width="10%"
                            style="border: 1px solid #7e7e7e;height:2mm; text-align:center; color:#222222;">
                            <b>PERIOD COVERED</b>
                        </th>
                        <th width="25%"
                            style="border: 1px solid #7e7e7e;height:2mm; text-align:center; color:#222222;">
                            <b>LOAN TYPE</b>
                        </th>
                        <th width="15%"
                            style="border: 1px solid #7e7e7e; height:2mm; text-align:center; color:#222222;">
                            <b>AMOUNT</b>
                        </th>
                    </tr>
                    <tr>
                        <td colspan="5" width="100%" style="text-align:left; margin:0mm; color:#222222;">
                            <b>Paying Company: {{ ucwords(strtolower($payco)) }}</b>
                        </td>
                    </tr>
                    @php
                        $total_for_payco = 0;
                        $current_row_count = 0;
                    @endphp
                    {{-- Looop Divisions under payco --}}
                    @foreach ($division as $br => $PayFreq)
                        {{-- Set Header --}}

                        <tr>
                            <td colspan="5" width="100%"
                                style="text-align:left; margin:0mm; margin-top:0mm; margin-bottom:0mm; left:10mm; color:#222222;">
                                <b>Branch: {{ ucwords(strtolower($br)) }}</b>
                            </td>
                        </tr>
                        @php
                            $current_row_count += 1;
                            $total_for_division = 0;
                        @endphp

                        @if ($current_row_count >= $max_allowed_row_per_page)
                            @include('Reports.LoanRemittances.components.break_page')
                            @php
                                $current_row_count = 0;
                            @endphp
                        @endif
                        {{-- Loop Freqs under div --}}
                        @foreach ($PayFreq as $freq => $employees)
                            {{-- Set Header --}}
                            <tr>
                                <td colspan="5" width="100%"
                                    style="font-style:italic; text-align:left; margin-top:0mm; margin-bottom:0mm; left:15mm; color:#222222;">
                                    {{ strtoupper(strtolower($freq)) }}
                                </td>
                            </tr>
                            @php
                                $current_row_count += 1;
                                $total_for_freq = 0;
                            @endphp

                            @if ($current_row_count >= $max_allowed_row_per_page)
                                @include('Reports.LoanRemittances.components.break_page')
                                @php
                                    $current_row_count = 0;
                                @endphp
                            @endif
                            {{-- Loop EE under freq --}}
                            @foreach ($employees as $emp)
                                {{-- Set Data --}}
                                <tr>
                                    <td width="10%" style="text-align:center; margin:0mm; color:#222222;">
                                        {{ trim($emp['account_code']) }}
                                    </td>
                                    <td width="40%" style="text-align:left; margin:0mm; color:#222222;">
                                        {{ trim($emp['Emp_Name']) }}
                                    </td>
                                    <td width="10%" style="text-align:center; margin:0mm; color:#222222;">
                                        {{ $params->PeriodCovered }}
                                    </td>
                                    <td width="25%" style="text-align:center; margin:0mm; color:#222222;">
                                        {{ trim($emp['Descript']) }}
                                    </td>
                                    <td width="15%" style="text-align:right; margin:0mm; color:#222222;">
                                        {{ number_format($emp['payment'], 2) }}
                                    </td>
                                </tr>
                                @php
                                    $current_row_count += max(1, ceil(strlen(trim($emp['Descript'])) / 24));
                                    $total_for_payco += round($emp['payment'], 2);
                                    $total_for_division += round($emp['payment'], 2);
                                    $total_for_freq += round($emp['payment'], 2);
                                @endphp
                                @if ($current_row_count >= $max_allowed_row_per_page)
                                    @include('Reports.LoanRemittances.components.break_page')
                                    @php
                                        $current_row_count = 0;
                                    @endphp
                                @endif
                            @endforeach
                            {{-- EE END LOOP --}}
                            <tr>
                                <td colspan="4" width="85%%"
                                    style="font-style:italic; text-align:left; margin-top:0mm; margin-bottom:0mm; left:15mm; color:#222222;">
                                    Total for {{ ucwords(strtolower($br)) }} - {{ strtoupper(strtolower($freq)) }}
                                </td>
                                <td colspan="1" width="15%%"
                                    style="border-top:1px solid black; text-align:right; margin-top:0mm; margin-bottom:0mm; margin-left:15mm; color:#222222;">
                                    {{ number_format($total_for_freq, 2) }}
                                </td>
                            </tr>
                            @php
                                $current_row_count += 1;
                                $totals[$payco][strtoupper(strtolower($br))][strtoupper(strtolower($freq))][
                                    'amount'
                                ] = $total_for_freq;
                            @endphp
                            @if ($current_row_count >= $max_allowed_row_per_page)
                                @include('Reports.LoanRemittances.components.break_page')
                                @php
                                    $current_row_count = 0;
                                @endphp
                            @endif
                        @endforeach
                        <tr>
                            <td colspan="4" width="85%%"
                                style="font-style:italic; text-align:left;font-weight:bold;  margin-top:0mm; margin-bottom:0mm; left:10mm; color:#222222;">
                                Total for {{ ucwords(strtolower($payco)) }} - {{ ucwords(strtolower($br)) }}
                            </td>
                            <td colspan="1" width="15%%"
                                style="border-top:1px solid black;text-align:right; margin-top:0mm; margin-bottom:0mm; left:15mm; color:#222222;">
                                {{ number_format($total_for_division, 2) }}
                            </td>
                        </tr>
                        @php
                            $current_row_count += 1;
                        @endphp
                        @if ($current_row_count >= $max_allowed_row_per_page)
                            @include('Reports.LoanRemittances.components.break_page')
                            @php
                                $current_row_count = 0;
                            @endphp
                        @endif
                        {{-- PAYFREQ END LOOP --}}
                    @endforeach
                    <tr>
                        <td colspan="4" width="85%%"
                            style="font-style:italic;font-weight:bold;  text-align:left; margin-top:0mm; margin-bottom:0mm; color:#222222;">
                            Total for {{ ucwords(strtolower($payco)) }}
                        </td>
                        <td colspan="1" width="15%%"
                            style="border-top:1px solid black;  text-align:right; margin-top:0mm; margin-bottom:0mm; left:15mm; color:#222222;">
                            {{ number_format($total_for_payco, 2) }}
                        </td>
                    </tr>
                    @php
                        $current_row_count += 1;
                    @endphp
                    @if ($current_row_count >= $max_allowed_row_per_page)
                        @include('Reports.LoanRemittances.components.break_page')
                        @php
                            $current_row_count = 0;
                        @endphp
                    @endif
                    {{-- DIV END LOOP --}}
                </table>
            </div>

            <footer class="non-signatory-footer">
                <table style='width: 100%; font-size:12px; margin-bottom:0px; height:50px; !important'>
                    <tr style="border-top: solid 1px #A7A7A7;">
                        <td style='text-align: left; width: 50%; font-size:9px;'><b> Payroll V2 | Run
                                date: <?php echo date('j-F Y h:i a'); ?> | Remittances - {{ strtoupper(strtolower($payco)) }}</b>
                        </td>
                        <td style='text-align: right; width: 50%; font-size:9px;'><strong class="page-number"></strong>
                        </td>
                    </tr>
                </table>
            </footer>

            <div style="page-break-after: always; "></div>
            <div id="table-container" style="position: relative; top:0mm; bottom:0mm; width:205mm; ">
                <table style='width:100%; font-size: 12px;'>
                    <tr>
                        <th width="45%"
                            style="border: 1px solid #7e7e7e; height:2mm; text-align:center; color:#222222;">
                            <b>PAYROLL GROUP</b>
                        </th>
                        <th width="15%"
                            style="border: 1px solid #7e7e7e;height:2mm; text-align:center; color:#222222;">
                            <b>DV DATE</b>
                        </th>
                        <th width="15%"
                            style="border: 1px solid #7e7e7e;height:2mm; text-align:center; color:#222222;">
                            <b>DV NUMBER</b>
                        </th>
                        <th width="25%"
                            style="border: 1px solid #7e7e7e;height:2mm; text-align:center; color:#222222;">
                            <b>AMOUNT</b>
                        </th>
                    </tr>
                    @php
                        $total = 0;
                    @endphp
                    @foreach ($totals[$payco] as $total_div_key => $total_divs)
                        {{-- freq --}}
                        @foreach ($total_divs as $total_freq_key => $total_freqs)
                            <tr>
                                <td width="45%%"
                                    style="font-style:italic;font-weight:bold;  text-align:left; margin-top:0mm; margin-bottom:0mm; color:#222222;">
                                    {{ $total_div_key }} {{ $total_freq_key }}
                                </td>
                                <td width="15%%"
                                    style="font-style:italic; text-align:left; margin-top:0mm; margin-bottom:0mm; color:#222222;">
                                    &nbsp;
                                </td>
                                <td width="15%%"
                                    style="font-style:italic; text-align:left; margin-top:0mm; margin-bottom:0mm; color:#222222;">
                                    &nbsp;
                                </td>
                                <td width="25%%"
                                    style="text-align:right; margin-top:0mm; margin-bottom:0mm; left:15mm; color:#222222;">
                                    {{ number_format($total_freqs['amount'], 2) }}
                                </td>
                            </tr>

                            @php
                                $total += round($total_freqs['amount'], 2);
                            @endphp
                        @endforeach
                    @endforeach
                    <tr>
                        <td colspan="3" width="75%%"
                            style="font-style:italic;font-weight:bold;  text-align:left; margin-top:0mm; margin-bottom:0mm; color:#222222;">
                            TOTAL
                        </td>
                        <td colspan="1" width="25%%"
                            style="border-top:1px solid black;  text-align:right; margin-top:0mm; margin-bottom:0mm; left:15mm; color:#222222;">
                            {{ number_format($total, 2) }}
                        </td>
                    </tr>
                </table>
            </div>
            <footer class="signatory-footer">
                <table class='page_footer' style='width: 100%; font-size:12px; '>
                    <tr style="border: 1px solid #7e7e7e">
                        <td colspan="1" width=50% style="height:6mm; text-align:center; color:#222222;"
                            bgcolor='E3E3E3'>
                            <b>PREPARED BY</b>
                        </td>
                        <td colspan="1" width=50% style="height:6mm; text-align:center; color:#222222;"
                            bgcolor='E3E3E3'>
                            <b>NOTED BY</b>
                        </td>
                    </tr>

                    <tr style="border: 1px solid #7e7e7e">
                        <td colspan="1" width=50%
                            style="border: 1px solid #7e7e7e; height:16mm; text-align:center; font-size:10px; vertical-align: bottom;">
                            <b>{{ $signatories->prepared['Name'] }}</b> <br />
                            <p style="font-size:8px!important;margin-top:0mm;margin-bottom:0mm;padding-bottom:0mm;">
                                {{ $signatories->prepared['Position'] }}</p>
                        </td>
                        <td colspan="1" width=50%
                            style="border: 1px solid #7e7e7e; height:16mm; text-align:center; font-size:10px; vertical-align: bottom;">
                            <b>{{ $signatories->noted['Name'] }}</b> <br />
                            <p style="font-size:8px!important;margin-top:0mm;margin-bottom:0mm;padding-bottom:0mm;">
                                {{ $signatories->noted['Position'] }}</p>
                        </td>
                    </tr>

                    <tr style="border-top: solid 1px #A7A7A7;">
                        <td style='text-align: left; width: 50%; font-size:9px;'><b> Payroll V2 | Run
                                date:<?php echo date('j-F Y h:i a'); ?> | Remittances - {{ strtoupper(strtolower($payco)) }}</b>
                        </td>
                        <td style='text-align: right; width: 50%; font-size:9px;'><strong
                                class="page-number"></strong>
                        </td>
                    </tr>
                </table>
            </footer>
            @if ($curr_row_pos < count($data))
                <div style="page-break-after: always;"> </div>
            @else
                <div>&nbsp;</div>
            @endif
        </page>
    @endforeach
</body>

</html>
