<!doctype html>


<html lang="en">
<meta charset="UTF-8">
<title>{{ strtoupper($header->division) }}`s 13th Month Payslip for {{ $header->month }} | {{ $header->year }}</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 70px 25px;
        }

        body {
            font-family: Arial, sans-serif;
        }

        header {
            position: fixed;
            top: -100px;
            left: 0px;
            right: 0px;
            height: 50px;
            background: #FFFFFF;
            padding-top: 40px;
        }

        .payslip-header {
            position: relative;
            color: #4682B4;
        }

        .payslip-header .title {
            position: absolute;
            width: 100mm;
            height: 7mm;
            left: 143mm;
            top: 0mm;
            font-size: 40px;
            text-align: left;
        }

        .payslip-header .company,
        .payslip-header .address,
        .payslip-header .city {
            position: absolute;
            width: 120mm;
            height: 7mm;
            left: 0mm;
            background: #FFFFFF;
            text-align: left;
        }

        .payslip-header .company {
            top: 0mm;
            font-size: 20px;
        }

        .payslip-header .address {
            top: 8mm;
            font-size: 10px;
        }

        .payslip-header .city {
            top: 12mm;
            font-size: 10px;
        }

        .payslip {
            position: relative;
            width: 150mm;
            padding-top: 2mm;
            background: #FFFFFF;
            color: #4682B4;

            /* to offset the header */
        }

        .employee-info .pay-period {
            width: 80mm;
            height: 5mm;
            font-weight: bold;
            font-size: 13px;
            color: black;
            text-align: left;
            padding-left: 2mm;
            margin-bottom: 5px;
        }

        .employee-info .info-title {
            width: 80mm;
            height: 5mm;
            font-weight: bold;
            background: #4682B4;
            font-size: 13px;
            color: #FFFFFF;
            text-align: left;
            padding-left: 2mm;

        }

        .employee-info .employee-name,
        .employee-info .job-title,
        .employee-info .department,
        .employee-info .location {
            width: 150mm;
            color: black;
            font-size: 12px;
            text-align: left;
        }

        .employee-info .employee-name {
            font-size: 15px;
        }

        #table-header {
            position: fixed;
            left: 130mm;
            top: 0mm;
            width: 60mm;
        }

        .pay-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }

        .pay-table th,
        .pay-table td {
            border: 2px;
            border-style: solid;
            border-color: #FFFFFF;
            padding: 1px;
            text-align: center;
        }

        .pay-table th {
            background-color: #4682B4;
            color: white;
        }

        .pay-table td {
            background-color: #F5F5DC;
        }

        #table-values {
            position: fixed;
            left: 0mm;
            top: 40mm;
            width: 200mm;
        }

        .values-table {
            width: 100%;
            border-collapse: collapse;

        }

        .values-table th {
            padding: 2mm;
            font-size: 14px;
            background-color: #D3D3D3;
            color: black;
            text-align: left;
            border-bottom: black 1px solid;
        }

        .values-table td {
            font-size: 9px;
            background-color: #FFFFFF;
            color: black;
            border-bottom: black 1px solid;
        }

        footer {
            position: fixed;
            bottom: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        .page-number:before {
            content: "Page: " attr(curr_page) " of " attr(total-page-count);
        }
    </style>
</head>

<body>
    @php
        $total_employees = count($payroll_data);
        $curr_row = 0;
    @endphp
    @foreach ($payroll_data as $values)
        @php
            $total_pages = 1;
            $curr_row++;
            $data = $values['data'];
            $pay_data = $values['pay_data'];

        @endphp
        <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

            <!-- Define header and footer blocks before your content -->
            <header class="header">
                <div class="payslip-header">
                    <div class="title">13th MONTH</div>
                    <div class="company">ETERNAL GARDENS MEMORIAL PARK CORP.</div>
                    <div class="address">4th Flr. 2113 Dominga Building III, Chino Roces Avenue cor. Dela Rosa St.</div>
                    <div class="city">Pio Del Pilar, Makati City</div>
                </div>
            </header>

            <div class="payslip">
                <div class="employee-info">
                    <div class="pay-period">PAY PERIOD: {{ $data->pay_month }} - {{ $data->pay_year }}</div>
                    <div class="info-title">EMPLOYEE INFORMATION</div>
                    <div class="employee-name"><b>{{ strtoupper($data->name) }}</b></div>
                    <div class="job-title">{{ strtoupper($data->Position) }}</div>
                    <div class="department">DEPARTMENT: {{ strtoupper($data->Department) }}</div>
                    <div class="location">LOCATION: {{ $data->Division }}</div>
                </div>
            </div>

            <div id="table-values">
                <table width="100%" style="margin-top: 5mm !important;">
                    <tr>
                        <td width='50%' style="vertical-align: top;">
                            <table class="values-table">
                                <tr>
                                    <th colspan="2">EARNINGS</th>
                                </tr>

                                <tr>
                                    <!-- credited earnings -->
                                    <td style="text-align: left; font-size: 12px !important;"><b>Basic Pay:</b>

                                    </td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        <b>{{ number_format($pay_data->BPay, 2) }}</b>

                                    </td>

                                </tr>

                                    <tr>
                                    <!-- credited earnings -->
                                    <td style="text-align: left; font-size: 12px !important;"><b>Adjustments:</b>

                                    </td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        <b>{{ number_format($pay_data->adjust, 2) }}</b>

                                    </td>

                                </tr>

                            </table>
                        </td>

                        <td width='50%' style="vertical-align: top;">
                            <table class="values-table">
                                <tr>
                                    <th colspan="2">DEDUCTIONS</th>
                                </tr>

                                <tr>
                                    <!-- credited earnings -->
                                    <td style="text-align: left; font-size: 12px !important;">Absences/Suspension:</td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        <b>{{ number_format($pay_data->AbsAmt + $pay_data->SusAmt, 2) }}</b>
                                    </td>

                                </tr>

                                <tr>
                                    <!-- credited earnings -->
                                    <td style="text-align: left; font-size: 12px !important;">KTF:</td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        <b>{{ number_format($pay_data->ktfloan, 2) }}</b>
                                    </td>

                                </tr>


                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td width='50%' style="vertical-align: top;">
                            <table class="values-table">
                                <tr>
                                    <th colspan="2">ABSENCES / SUSPENSION</th>
                                </tr>

                                <tr>

                                    <td style="text-align: left; font-size: 12px !important;">Absences</td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        <b>{{ number_format($pay_data->AbsDays, 1) }}</b> day/s
                                    </td>

                                </tr>

                                <tr>

                                    <td style="text-align: left; font-size: 12px !important;">Suspension
                                    </td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        <b>{{ number_format($pay_data->SusDays, 1) }}</b> day/s
                                    </td>

                                </tr>



                            </table>
                        </td>

                        <td width='50%' style="vertical-align: top;">
                            <table class="values-table">
                                <tr>
                                    <th colspan="2">GROSS EARNINGS</th>
                                </tr>

                                <tr>

                                    <td style="text-align: left; font-size: 12px !important;"><b>Gross Earnings</b></td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        <b>{{ number_format($pay_data->Gross, 2) }}</b>
                                    </td>

                                </tr>

                                <tr>

                                    <td style="text-align: left; font-size: 12px !important;"><b>(LESS) - Total
                                            Deductions</b>
                                    </td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        <b>{{ number_format(0, 2) }}</b>
                                    </td>

                                </tr>


                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td>&nbsp;</td>
                    </tr>
                    <tr>
                        <td width='100%' colspan="2" style="vertical-align: top;">
                            <table class="values-table">
                                <tr>
                                    <th colspan="2">PAYROLL SUMMARY</th>
                                </tr>
                            </table>
                        </td>
                    <tr>
                    <tr>
                        <td width='50%' style="vertical-align: top;">
                            &nbsp;
                        </td>

                        <td width='50%' style="vertical-align: top;">
                            <table class="values-table" style="margin-top: 0mm !important;">
                                <tr>

                                    <td style="text-align: left;"><b style="font-size: 13px;">GROSS EARNINGS:</b></td>
                                    <td style="text-align: right;"><b
                                            style="font-size: 13px;">{{ number_format($pay_data->Gross, 2) }}</b></td>
                                </tr>

                                <tr>

                                    <td style="text-align: left;"><b style="font-size: 13px;">LESS - TOTAL
                                            DEDUCTIONS:</b></td>
                                    <td style="text-align: right;"><b
                                            style="font-size: 13px;">{{ number_format($pay_data->ktfloan + $pay_data->SusAmt + $pay_data->AbsAmt, 2) }}</b>
                                    </td>
                                </tr>

                                <tr>

                                    <td style="text-align: left;"><b style="font-size: 13px;">NET PAY:</b></td>
                                    <td style="text-align: right;"><b
                                            style="font-size: 13px;">{{ number_format($pay_data->Net, 2) }}</b></td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                </table>
            </div>


            @if ($curr_row < $total_employees)
                <div style="page-break-after: always; "></div>
            @endif
        </page>
    @endforeach
</body>

</html>
