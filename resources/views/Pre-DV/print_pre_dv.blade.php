<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>PAYROLL PRE-DV DATA</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 70px 25px;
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
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        @php
        // initialize
        date_default_timezone_set('Asia/Hong_Kong');
        @endphp
        <!-- Define header and footer blocks before your content -->
        <header>

            <hr style=" border: none;
               height: 2px;
               background-color: black;" />
            <div style='text-align:left; position:absolute; width:198mm; height:10mm; left:0mm; top:5mm; border:solid 0px; font-size:22px;'>
                <b>PAYROLL PRE-DV DATA</b>
            </div>

            <div style='position:absolute; width:80mm; height:5mm; left:0mm; top:15mm;'>
                <table style='font-size:11px;' width="100%">
                    <tr>
                        <td width="25mm" style="text-align:left;">
                            Branch
                        </td>
                        <td width="5mm" style="text-align:left;">
                            <b>:</b>
                        </td>
                        <td width="50mm" style="text-align:left;">
                            {{ $head->branch }}
                        </td>
                    </tr>
                    <tr>
                        <td width="25mm" style="text-align:left;">
                            Paying Company
                        </td>
                        <td width="5mm" style="text-align:left;">
                            <b>:</b>
                        </td>
                        <td width="50mm" style="text-align:left;">
                            {{ $head->payco }}
                        </td>
                    </tr>

                    <tr>
                        <td width="25mm" style="text-align:left;">
                            DV For
                        </td>
                        <td width="5mm" style="text-align:left;">
                            <b>:</b>
                        </td>
                        <td width="50mm" style="text-align:left;">
                            {{ $head->branch }}
                        </td>
                    </tr>

                    <tr>
                        <td width="25mm" style="text-align:left;">
                            Payroll Group
                        </td>
                        <td width="5mm" style="text-align:left;">
                            <b>:</b>
                        </td>
                        <td width="50mm" style="text-align:left;">
                            {{ $head->payfreq }}
                        </td>
                    </tr>

                    <tr>
                        <td width="25mm" style="text-align:left;">
                            Payroll Period
                        </td>
                        <td width="5mm" style="text-align:left;">
                            <b>:</b>
                        </td>
                        <td width="50mm" style="text-align:left;">
                            {{ $head->pay_period }}
                        </td>
                    </tr>

                    <tr>
                        <td width="25mm" style="text-align:left;">
                            Level
                        </td>
                        <td width="5mm" style="text-align:left;">
                            <b>:</b>
                        </td>
                        <td width="50mm" style="text-align:left;">
                            {{ $head->level }}
                        </td>
                    </tr>
                </table>

                <table style='border:1px solid #7e7e7e; font-size:11px; margin-top:5mm;' width="100%">
                    <tr>
                        <td width="46mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                            <b>ACCOUNT CODE</b>
                        </td>
                        <td width="100mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                            <b>ACCOUNT NAME</b>
                        </td>
                        <td width="25mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                            <b>DEBIT</b>
                        </td>
                        <td width="25mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                            <b>CREDIT</b>
                        </td>
                    </tr>
                </table>
            </div>

        </header>

        <div id="table-container" style="position: relative; top:55mm; bottom:0mm; width:198mm; ">
            <table width="100%" style='font-size:15px; position:relative; '>
                @php
                $total_rows = 1;
                $count = 0;
                // here
                $tCredit = 0;
                $tDebit = 0;
                @endphp
                @foreach ($accounts as $row)
                @php

                @endphp
                <tr>
                    <td width="46mm" align="left" style="font-size:11px;">
                        {{ $row['acctcode'] }}
                    </td>
                    <td width="100mm" align="left" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['acctname'] }}
                    </td>
                    <td width="25mm" align="right" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['debit'] == floatval($row['debit']) > 0 ? number_format(floatval($row['debit']), 2) : '' }}
                    </td>
                    <td width="25mm" align="right" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['credit'] == floatval($row['credit']) > 0 ? number_format(floatval($row['credit']), 2) : '' }}
                    </td>
                </tr>
                @php
                $tDebit += floatval($row['debit']) ? floatval($row['debit']) : $row['debit'];
                $tCredit += floatval($row['credit']) ? floatval($row['credit']) : $row['credit'];
                $total_rows = $count != 0 ? ($total_rows += $count) : $total_rows + 1;
                @endphp
                @if ($total_rows > 60)
                @php
                $total_rows = 1;
                @endphp
            </table>

            <div style="position: fixed; bottom: 10px; left: 0px; right: 0px; height: 50px;">
                <table style='width: 100%; font-size:15px; '>
                    <tr style="border-top: solid 1px #A7A7A7;">
                        <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php echo date('j-F Y h:i a'); ?></b>
                        </td>
                        <td colspan="2" style='text-align: right; width: 25%; font-size:9px;'><strong class="page-number"></strong>
                        </td>
                    </tr>
                </table>
            </div>

            <div style="page-break-after: always; "></div>

            <table width="100%" style='position:relative; border:1px solid #7e7e7e; font-size:11px; top:-25mm;'>
                <tr>
                    <td width="46mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>ACCOUNT CODE</b>
                    </td>
                    <td width="100mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>ACCOUNT NAME</b>
                    </td>
                    <td width="25mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>DEBIT</b>
                    </td>
                    <td width="25mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>CREDIT</b>
                    </td>
                </tr>
                @endif
                @endforeach

                {{-- total --}}
                <tr>
                    <td colspan="4">
                        <hr style=" border: none;
               height: 2px;
               background-color: black;" />
                    </td>
                </tr>
                <tr>
                    <td colspan="2" style="text-align: right;font-size:11px;">
                        <b>TOTAL</b>
                    </td>
                    <td width="25mm" style="text-align: right; font-size:11px;">
                        <b>{{ $tDebit > 0 ? number_format($tDebit, 2) : '' }}</b>
                    </td>
                    <td width="25mm" style="text-align: right; font-size:11px;">
                        <b>{{ $tCredit > 0 ? number_format($tCredit, 2) : '' }}</b>
                    </td>
                </tr>
            </table>

        </div>

        <footer>
            <table class='page_footer' style='width: 100%; font-size:12px; '>
                <tr style="border: 1px solid #7e7e7e">
                    <td colspan="2" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>PREPARED BY</b>
                    </td>
                    <td colspan="2" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>NOTED BY</b>
                    </td>
                </tr>

                <tr style="border: 1px solid #7e7e7e">
                    <td colspan="2" style="border: 1px solid #7e7e7e; height:16mm; text-align:center; font-size:10px; vertical-align: bottom;">
                        <b>{{ $head->prepared }}</b> <br />
                        <p style="font-size:8px!important;">{{ $head->preparedpos }}</p>
                    </td>
                    <td colspan="2" style="border: 1px solid #7e7e7e; height:16mm; text-align:center; font-size:10px; vertical-align: bottom;">
                        <b>UMALI, ERNESTO N.</b> <br />
                        <p style="font-size:8px!important;">BUDGET AND COMPLIANCE MANAGER</p>
                    </td>
                </tr>

                <tr style="border: solid 1px #A7A7A7;">
                    <td colspan="2" style='text-align: left; width: 50%; font-size:9px;'><b>Run
                            date:<?php echo date('j-F Y h:i a'); ?></b></td>
                    <td colspan="2" style='text-align: right; width: 25%; font-size:9px;'><strong class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>

    </page>

</body>

</html>
