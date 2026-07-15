</table>
</div>

<footer class="non-signatory-footer">
    <table style='width: 100%; font-size:12px; margin-bottom:0px; height:50px;!important'>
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
<header>
    <div style='text-align:left; position:absolute; width:205mm; height:3mm; left:3mm; top:0mm; border:solid 0px;'>
        <img style="margin: 5px;" src='eg_logo.png' height=110 width=350 />
    </div>
    <div style='text-align:left; position:absolute; width:205mm; height:5mm; left:0mm; top:25mm; border:solid 0px;'>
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
            <th width="10%" style="border: 1px solid #7e7e7e; height:2mm; text-align:center; color:#222222;">
                <b>ACCOUNT CODE</b>
            </th>
            <th width="40%" style="border: 1px solid #7e7e7e;height:2mm; text-align:center; color:#222222;">
                <b>NAME</b>
            </th>
            <th width="10%" style="border: 1px solid #7e7e7e;height:2mm; text-align:center; color:#222222;">
                <b>PERIOD COVERED</b>
            </th>
            <th width="25%" style="border: 1px solid #7e7e7e;height:2mm; text-align:center; color:#222222;">
                <b>LOAN TYPE</b>
            </th>
            <th width="15%" style="border: 1px solid #7e7e7e; height:2mm; text-align:center; color:#222222;">
                <b>AMOUNT</b>
            </th>
        </tr>
