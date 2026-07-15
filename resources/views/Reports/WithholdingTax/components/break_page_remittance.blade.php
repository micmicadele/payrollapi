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
<div style="page-break-after: always"></div>
<div style="width:270mm;">
    <table style="width: 100%; margin-left: 5mm; margin-right: 5mm;">
        <tr>
            <td colspan="10" style="width: 100%;">
                <div class="text-left" style="line-height:1.4; width: 100%; border-bottom: 1px solid #000;">
                    <span style="font-size:15px; font-weight:bold;">Withholding Tax Report</span> <br />

                    <span
                        style="font-size: 12px;">{{ $header->type == 'annual' ? 'Year ' . $header->pay_year : 'Month of ' . $header->pay_month . ' - ' . $header->pay_year }}</span>
                </div>
            </td>
        </tr>
        @if (!$is_payco)
            <tr>
                <th style="width: 4%; text-align:center;">No</th>
                <th style="width: 23%; text-align:center;">Name</th>
                {{-- <th style="width: 7%; text-align:center;">Salary</th>
                <th style="width: 10%; text-align:center;">T.I.N</th>
                <th style="width: 7%; text-align:center;">Exemp Code</th> --}}
                <th style="width: 14.8%; text-align:center;">Gross</th>
                <th style="width: 14.8%; text-align:center;">O.T Pay & N.D Pay</th>
                <th style="width: 14.8%; text-align:center;">Mandatory Government Contributions</th>
                <th style="width: 14.8%; text-align:center;">Taxable</th>
                <th style="width: 14.8%; text-align:center;">Wtax</th>
            </tr>
        @endif
