<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">

    <title>Index</title>
    <meta content="" name="description">
    <meta content="" name="keywords">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap"
        rel="stylesheet">

</head>
<style>
    body {
        font-family: 'Poppins', sans-serif;
        font-size: 16px;
    }

    table {
        caption-side: bottom;
        border-collapse: collapse;
        width: 100%;
    }

    tbody,
    td,
    tfoot,
    th,
    thead,
    tr {
        border-color: inherit;
        border-style: solid;
        border-width: 0;
        line-height: 15px;
    }

    p {
        margin: 0;
    }
</style>

<body>
    <table>
        <tbody>
            <tr>
                <td colspan="1" width="30%" style="vertical-align: top;">
                    <img src="https://jyotishrahsya.com/wp-content/uploads/2018/02/Artboard-1-3.png" alt=""
                        style="width: 100%; margin-left: 38px;">
                    <h3 style="margin:0;">Jyotish Rahsya</h3>
                </td>
                <td colspan="9" style="text-align: center; padding-right: 130px;" width="70%">
                    <h2 style="margin: 0;">Invoice Voucher</h2>
                    <p>(Original for recipient)</p>
                    <p>M/S PRABHU JYOTISH SANSTHAN</p>
                    <p>Supplier GSTIN: 09CEDPK5229L1Z6, Website: www.jyotishrahsya.com,</p>
                    <p>E-mail: onboarding@jyotishrahsya.com</p>
                </td>
            </tr>

            <tr>
                <td colspan="10" style="text-align: center;">
                    <p style="margin-top: 10px;">ADDRESS: RAMKOT NEAR KATRA SCHOOL, AYODHYA, FAIZABAD, Faizabad, Uttar
                        Pradesh, 224123</p>
                </td>
            </tr>

            <tr>
                <td colspan="2">
                    <h4 style="margin-bottom: 0;">Customer Address:</h4>
                    <p>{{ $PaymentSuccess->name }} <br> {{ $PaymentSuccess->current_address }} -
                        {{ $PaymentSuccess->pincode }} <br> {{ $PaymentSuccess->address }}</p>
                    <p style="margin-bottom: 20px;"><b>Place of Supply:</b> UP</p>
                </td>
                <td colspan="8" style="padding-left: 190px;">
                    <p><b>Transaction Id:</b> {{ $PaymentSuccess->transaction_id }}</p>
                    <p><b>Payment Id:</b> {{ $PaymentSuccess->order_id }}</p>
                    <p><b>Recipient GSTIN:</b></p>
                    <p><b>Invoice Voucher No:</b> CY/{{ $idWithLeadingZeros }}</p>
                    <p><b>Invoice Voucher Date:</b> {{ $PaymentSuccess->created_at->format('Y-m-d H:i:s A') }}</p>
                </td>
            </tr>

            <tr>
                <th colspan="1" rowspan="2" style="border: 1px solid black; text-align: center;">Description</th>
                <th colspan="1" rowspan="2" style="border: 1px solid black; text-align: center;">Total</th>
                <th colspan="1" rowspan="2" style="border: 1px solid black; text-align: center;">Discount</th>
                <th colspan="1" rowspan="2" style="border: 1px solid black; text-align: center;">Taxable Value
                </th>
                <th colspan="2" style="border: 1px solid black; text-align: center;">SGST</th>
                <th colspan="2" style="border: 1px solid black; text-align: center;">CGST</th>
                <th colspan="2" style="border: 1px solid black; text-align: center;">IGST</th>
            </tr>
            <tr>
                <td colspan="1" style="border: 1px solid black; text-align: center;"><b>Rate</b></td>
                <td colspan="1" style="border: 1px solid black; text-align: center;"><b>Amount</b></td>
                <td colspan="1" style="border: 1px solid black; text-align: center;"><b>Rate</b></td>
                <td colspan="1" style="border: 1px solid black; text-align: center;"><b>Amount</b></td>
                <td colspan="1" style="border: 1px solid black; text-align: center;"><b>Rate</b></td>
                <td colspan="1" style="border: 1px solid black; text-align: center;"><b>Amount</b></td>
            </tr>
            <tr>
                <td style="border: 1px solid black;">{{ $PaymentSuccess->remark }}</td>
                <td style="border: 1px solid black; text-align: end;">{{ $PaymentSuccess->amount }}</td>
                <td style="border: 1px solid black; text-align: end;">0.0</td>
                <td style="border: 1px solid black; text-align: end;">{{ $PaymentSuccess->amount }}</td>
                <td style="border: 1px solid black; text-align: end;">9.0%</td>
                <td style="border: 1px solid black; text-align: end;">{{ $gst }}</td>
                <td style="border: 1px solid black; text-align: end;">9.0%</td>
                <td style="border: 1px solid black; text-align: end;">{{ $gst }}</td>
                <td style="border: 1px solid black; text-align: end;">0.0%</td>
                <td style="border: 1px solid black; text-align: end;">0.0</td>
            </tr>
            <tr>
                <td colspan="3" style="border: 1px solid black; text-align: end;"><b>Total</b></td>
                <td colspan="1" style="border: 1px solid black; text-align: end;">
                    <b>{{ $PaymentSuccess->amount }}</b></td>
                <td colspan="2" style="border: 1px solid black; text-align: end;"><b>{{ $gst }}</b></td>
                <td colspan="2" style="border: 1px solid black; text-align: end;"><b>{{ $gst }}</b></td>
                <td colspan="2" style="border: 1px solid black; text-align: end;"><b>0.0</b></td>
            </tr>
            <tr>
                @php
                    $totalPrice = $PaymentSuccess->total_amount - $PaymentSuccess->gst_amount;
                @endphp
                <td colspan="3" style="border: 1px solid black; text-align: end;"><b>Total Price Without GST :</b>
                </td>
                <td colspan="7" style="border: 1px solid black;"><b>INR {{ $totalPrice }}</b></td>
            </tr>
            <tr>
                <td colspan="3" style="border: 1px solid black; text-align: end;"><b>Wallet Deducted</b></td>
                <td colspan="7" style="border: 1px solid black;"><b>INR {{ $PaymentSuccess->wallet_deducted }}</b>
                </td>
            </tr>
            <tr>
                <td colspan="3" style="border: 1px solid black; text-align: end;"><b>Total Tax</b></td>
                <td colspan="7" style="border: 1px solid black;"><b>INR {{ $PaymentSuccess->gst_amount }}</b></td>
            </tr>
            <tr>
                <td colspan="3" style="border: 1px solid black; text-align: end;"><b>Total amount</b></td>
                <td colspan="7" style="border: 1px solid black;"><b>INR {{ $PaymentSuccess->total_amount }}</b></td>
            </tr>
            <tr>
                <td colspan="3" style="border: 1px solid black; text-align: end;"><b>Total amount (in words)</b>
                </td>
                <td colspan="7" style="border: 1px solid black;"><b>INR {{ $totalAmountWords }}</b></td>
            </tr>
            <tr>
                <td colspan="3" style="border: 1px solid black; text-align: end;"><b>Total amount received</b></td>
                <td colspan="7" style="border: 1px solid black;"><b>INR {{ $PaymentSuccess->total_amount }}</b>
                </td>
            </tr>

            <tr>
                <td colspan="10">
                    <p style="margin-top: 10px;">To view your transaction history, please visit: www.jyotishrahsya.com
                    </p>
                </td>
            </tr>

            <!-- <tr>
      <td colspan="10" style="text-align: start;"><h4 style="margin-bottom: 0;">Other details:</h4></td>
    </tr>

    <tr>
      <td colspan="3">
        <p>HSN/SAC</p>
        <p>Whether tax is payable on reverse charge basis</p>
        <p>PAN Number</p>
      </td>
      <td colspan="7">
        <p>: 999799</p>
        <p>: No</p>
        <p>: AAGCC0196A</p>
      </td>
    </tr> -->

            <tr>
                <td colspan="10">
                    <p style="margin-top: 50px; font-weight:bold;">This is a computer generated invoice voucher, no
                        signatures required</p>
                </td>
            </tr>
        </tbody>
    </table>
</body>

</html>
