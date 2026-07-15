<header>
    <div style=" position:absolute; top:0mm; bottom:0mm; left:0mm; width:285mm;">
        <hr
            style="margin-top:0mm; margin-bottom:0mm; border: none; width:285mm; height: 2px; background-color: black;" />
        <table width="100%">
            <tr>
                <td colspan="3" style="width:285mm; text-align:left; font-size: 18px; font-weight:bold;">PAYROLL
                    REGISTER
                    {{ strtoupper(strtolower($head->pay_freq)) }}
                </td>
            </tr>
            <tr>
                <td style="width:30mm; text-align:left; font-size: 12px;">DV For</td>
                <td style="width:2mm; text-align:center; font-size: 12px;">:</td>
                <td style="width:266mm; text-align:left; font-size: 12px;">{{ $key }}</td>
            </tr>
            <tr>
                <td style="width:30mm; text-align:left; font-size: 12px;">For Month</td>
                <td style="width:2mm; text-align:center; font-size: 12px;">:</td>
                <td style="width:266mm; text-align:left; font-size: 12px;">{{ $head->pay_month }} {{ $head->pay_year }}
                </td>
            </tr>
        </table>
        <hr
            style="margin-top:3mm; margin-bottom:3mm; border: none; height: 2px; background-color: black; width:285mm;" />

        <table width="100%" cellspacing='0' cellpadding='0' border='1'
            style="border-top-style:none; text-align:center">
            <tr>
                <th width=25mm rowspan=3 colspan=2 valign='middle' bgcolor='#C0C0C0' style="font-size:8px!important;">
                    Payco /
                    Branch</th>
                <th width=75mm colspan=8 bgcolor='#C0C0C0' style="font-size:8px!important;">INCOME</th>
                <th width=10mm rowspan=3 valign='middle' bgcolor='#C0C0C0' style="font-size:8px!important;">
                    Gross<br />Pay</th>
                <th width=165mm valign='center' colspan=20 valign='middle' bgcolor='#C0C0C0'
                    style="font-size:8px!important;">DEDUCTIONS</th>
                <th width=10mm rowspan=3 valign='middle' bgcolor='#C0C0C0' style="font-size:8px!important;">NET
                    <br />Pay
                </th>
            </tr>
            <tr>
                <th width=8mm rowspan=2 valign='middle' bgcolor='#C0C0C0' style="font-size:7px!important;">
                    Basic<br />Pay</th>
                <th width=8mm rowspan=2 valign='middle' bgcolor='#C0C0C0' style="font-size:7px!important;">Abs /
                    <br />Susp
                </th>
                <th width=8mm rowspan=2 valign='middle' bgcolor='#C0C0C0' style="font-size:7px!important;">OT</th>
                <th width=8mm rowspan=2 valign='middle' bgcolor='#C0C0C0' style="font-size:7px!important;">ND</th>
                <th width=8mm rowspan=2 valign='middle' bgcolor='#C0C0C0' style="font-size:7px!important;">Late /
                    <br />UT
                </th>
                <th width=8mm rowspan=2 valign='middle' bgcolor='#C0C0C0' style="font-size:7px!important;">Adj</th>
                <th width=8mm colspan=2 valign='middle' bgcolor='#C0C0C0' style="font-size:7px!important;">Allowances
                </th>
                <th width=8mm rowspan=2 valign='middle' bgcolor='#C0C0C0' style="font-size:7px!important;">W/Tax</th>
                <th width=34mm colspan=4 valign='middle' bgcolor='#C0C0C0' style="font-size:8px!important;">Premiums
                </th>
                <th width=17mm colspan=2 valign='middle' bgcolor='#C0C0C0' style="font-size:8px!important;">KTF</th>
                <th width=8mm rowspan=2 valign='middle' bgcolor='#C0C0C0' style="font-size:7px!important;">ADV</th>
                <th width=69mm colspan=8 valign='middle' bgcolor='#C0C0C0' style="font-size:8px!important;">Loans</th>
                <th width=26mm colspan=3 valign='middle' bgcolor='#C0C0C0' style="font-size:8px!important;">Insurances
                </th>
                <th width=8mm rowspan=2 valign='middle' bgcolor='#C0C0C0' vertical-align: middle;
                    style="font-size:5px!important;">
                    Total<br />Deduction</th>
            </tr>
            <tr>
                <th width=8mm valign='middle' bgcolor='#C0C0C0' style="font-size:5px!important;">ECOLA
                </th>
                <th width=8mm valign='middle' bgcolor='#C0C0C0' style="font-size:5px!important;">Other</th>
                <th width=8mm valign='middle' bgcolor='#C0C0C0' style="font-size:5px!important;">SSS</th>
                <th width=8mm valign='middle' bgcolor='#C0C0C0' style="font-size:5px!important;">SSS MPF</th>
                <th width=8mm valign='middle' bgcolor='#C0C0C0' style="font-size:5px!important;">Phil-<br />Health</th>
                <th width=8mm valign='middle' bgcolor='#C0C0C0' style="font-size:5px!important;">Pag-<br />Ibig</th>
                <th width=8mm valign='middle' bgcolor='#C0C0C0' style="font-size:5px!important;">Equity</th>
                <th width=8mm valign='middle' bgcolor='#C0C0C0' style="font-size:5px!important;">Investors</th>
                <th width=8mm valign='middle' bgcolor='#C0C0C0' style="font-size:5px!important;">SSS</th>
                <th width=8mm valign='middle' bgcolor='#C0C0C0' style="font-size:5px!important;">Pag-<br />Ibig</th>
                <th width=8mm valign='middle' bgcolor='#C0C0C0' style="font-size:5px!important;">KTF</th>
                <th width=8mm valign='middle' bgcolor='#C0C0C0' style="font-size:5px!important;">FigLic</th>
                <th width=8mm valign='middle' bgcolor='#C0C0C0' style="font-size:5px!important;">CSBI</th>
                <th width=8mm valign='middle' bgcolor='#C0C0C0' style="font-size:5px!important;">Cal Fund</th>
                <th width=8mm valign='middle' bgcolor='#C0C0C0' style="font-size:5px!important;">EGMPC</th>
                <th width=8mm valign='middle' bgcolor='#C0C0C0' style="font-size:5px!important;">Other</th>
                <th width=8mm valign='middle' bgcolor='#C0C0C0' style="font-size:5px!important;">FLIFE</th>
                <th width=8mm valign='middle' bgcolor='#C0C0C0' style="font-size:5px!important;">MCard</th>
                <th width=8mm valign='middle' bgcolor='#C0C0C0' style="font-size:5px!important;">EPI</th>
            </tr>
        </table>
    </div>
</header>

<footer class="non-signatory-footer">
    <table class='page_footer' style='width: 100%; font-size:12px; '>
        <tr style="border-top: solid 1px #A7A7A7;">
            <td style='text-align: left; width: 75%; font-size:9px;'><b> Payroll V2 | Run
                    date:<?php echo date('j-F Y h:i a'); ?> | PAYROLL REGISTER
                    {{ strtoupper(strtolower($head->pay_freq)) . ' | ' . $head->pay_month . ' - ' . $head->pay_year }}</b>
            </td>
            <td style='text-align: right; width: 25%; font-size:9px;'><strong class="page-number"></strong>
            </td>
        </tr>
    </table>
</footer>
