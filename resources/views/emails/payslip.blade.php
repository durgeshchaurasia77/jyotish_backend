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
        href="https://fonts.googleapis.com/css2?family=Nunito:ital,wght@0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;0,1000;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900;1,1000&display=swap"
        rel="stylesheet">

</head>
<style>
    body {
        font-family: 'Nunito', sans-serif;
        font-size: 16px;
    }

    table {
        caption-side: bottom;
        border-collapse: collapse;
        width: 100%;
        margin: auto;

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
    }

    table,
    tr,
    td,
    th,
    tbody,
    thead,
    tfoot {
        page-break-inside: avoid !important;
    }

    /*table, tbody, tr, td {page-break-inside: auto !important;}
thead { display: table-header-group; } tfoot { display: table-header-group; } tr { page-break-inside: avoid; }*/
</style>

<body>
    <table style="">
        <tbody>
            <tr>
                <th><img src="https://jyotish.techsaga.live/assets/img/jyotishrahashya_pink_logo.png"
                        style="text-align: center; padding: 10px;"></th>
            </tr>
            <tr>
                <th style="text-align: center; padding-bottom: 20px;">Declaration</th>
            </tr>
            <tr>
                <td style="padding: 0px 40px;"><strong>Date:</strong> {{ $earningsByAstrologerMonthly[0]['date'] }}</td>
            </tr>
            <tr>
                <td style="padding: 0px 40px;"><strong>Place:</strong> Ayodhya</td>
            </tr>
            <tr>
                <th style="text-align: center; padding-top: 20px;">TO WHOM SO EVER IT MAY CONCERN</th>
            </tr>
            <tr>
                <td style="padding: 20px 40px;">This is to certify that <strong>{{ $astrologer->name }}</strong> has
                    been associated with <strong>Jyotish Rahsaya</strong> in the
                    capacity of a consultant under the name of <strong>{{ $astrologer->display_name }}</strong> and is
                    providing services to the
                    clients on the portal.</td>
            </tr>
            <tr>
                <td style="padding: 0px 40px;"><strong>{{ $astrologer->name }}</strong> has been associated with
                    <strong>Jyotish Rahsaya</strong> since
                    <strong>{{ \Carbon\Carbon::parse($astrologer->astro_created_at)->format('M d, Y') }}
                    </strong> and is
                    still working with <strong>Jyotish Rahsaya</strong> to help people through astrological reading.
                </td>
            </tr>
            <tr>
                <td style="padding: 20px 60px;">Earning statement after deduction of TDS:</td>
            </tr>
            <tr>
                <td style="padding: 10px 60px;">
                    <table style="border: 1px solid black;">
                        <tbody>
                            <tr style="border: 1px solid black;">
                                <th style="text-align: center; padding: 10px; border: 1px solid black;">Month/Year</th>
                                <th style="text-align: center; padding: 10px; border: 1px solid black;">Gross Earning
                                </th>
                                <th style="text-align: center; padding: 10px; border: 1px solid black;">TDS Rate</th>
                                <th style="text-align: center; padding: 10px; border: 1px solid black;">Net Earning</th>
                            </tr>
                            @foreach ($earningsByAstrologerMonthly as $monthly)
                                <tr>
                                    <td style="text-align: center; padding: 10px; border: 1px solid black;">
                                        {{ $monthly['month'] }} </td>
                                    <td style="text-align: center; padding: 10px; border: 1px solid black;">Rs
                                        {{ $monthly['payAvailableBalance'] }} </td>
                                    <td style="text-align: center; padding: 10px; border: 1px solid black;">Rs
                                        {{ $monthly['tdsCharge'] }}</td>
                                    <td style="text-align: center; padding: 10px; border: 1px solid black;">Rs
                                        {{ $monthly['payTdsCharge'] }}</td>
                                </tr>
                            @endforeach

                        </tbody>
                    </table>
                </td>
            </tr>
            <tr>
                <td style="padding: 10px 40px 0 40px;"><strong>Sincerely,</strong></td>
            </tr>
            <tr>
                <td style="height: 50px;"></td>
            </tr>
            <tr>
                <td style="padding: 0px 40px;"><strong>Naincy <br> HR Manager, Jyotish Rahsaya</strong></td>
            </tr>
            <tr>
                <td style="padding: 0px 40px 20px 40px;">
                    <hr>
                </td>
            </tr>
            <tr>
                <td style="text-align: center; padding: 0px 40px;">Jyotish Rahsaya</td>
            </tr>
            <tr>
                <td style="text-align: center; padding: 0px 40px;">Prabhu Jyotish Sansthan Raghav, Puram Ramghat,
                    Ayodhya .Uttar Pradesh - 224123</td>
            </tr>
            <tr>
                <td style="text-align: center; padding: 0px 40px;">onboarding@jyotishrahsya.com</td>
            </tr>
            <tr>
                <td style="text-align: center; padding: 0px 40px;"><u>www.jyotishrahsya.com</u></td>
            </tr>
        </tbody>
    </table>
</body>

</html>
