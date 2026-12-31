<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Certificate {{ $certificate->certificate_number }}</title>
<style>
    @page {
        size: a4 landscape;
        margin: 0;
    }
    * { box-sizing: border-box; }
    body {
        margin: 0;
        padding: 0;
        font-family: "DejaVu Sans", sans-serif;
        color: #1b2040;
        background: #ffffff;
    }
    .sheet {
        width: 297mm;
        height: 210mm;
        padding: 12mm;
        position: relative;
        background: #fcfbfe;
    }
    .outer-frame {
        width: 100%;
        height: 100%;
        border: 6px solid #1b2040;
        padding: 5px;
        position: relative;
    }
    .inner-frame {
        width: 100%;
        height: 100%;
        border: 2px solid #c99a2e;
        padding: 14mm 18mm;
        text-align: center;
        position: relative;
        background: #ffffff;
    }
    .corner {
        position: absolute;
        width: 18px;
        height: 18px;
        border: 3px solid #c99a2e;
    }
    .corner-tl { top: 6px; left: 6px; border-right: none; border-bottom: none; }
    .corner-tr { top: 6px; right: 6px; border-left: none; border-bottom: none; }
    .corner-bl { bottom: 6px; left: 6px; border-right: none; border-top: none; }
    .corner-br { bottom: 6px; right: 6px; border-left: none; border-top: none; }

    .watermark {
        position: absolute;
        top: 72mm;
        left: 0;
        right: 0;
        text-align: center;
        font-size: 62pt;
        font-weight: bold;
        color: rgba(220, 38, 38, 0.14);
        letter-spacing: 12px;
        transform: rotate(-18deg);
    }

    .logo-wrap {
        margin-bottom: 4mm;
    }
    .seal-table {
        margin: 0 auto;
        border-collapse: collapse;
    }
    .seal-circle {
        width: 44px;
        height: 44px;
        border-radius: 22px;
        background: #4f3ccc;
        color: #ffffff;
        font-weight: bold;
        font-size: 16pt;
        line-height: 44px;
        text-align: center;
        border: 2px solid #c99a2e;
    }
    .institution {
        font-size: 14pt;
        font-weight: bold;
        color: #1b2040;
        letter-spacing: 2px;
        text-transform: uppercase;
        margin-top: 2mm;
    }
    .subtitle {
        font-size: 9pt;
        color: #5f6580;
        letter-spacing: 1.5px;
        text-transform: uppercase;
        margin-top: 1mm;
    }
    .divider {
        width: 70mm;
        height: 2px;
        background: #c99a2e;
        margin: 5mm auto;
    }
    .heading {
        font-family: "DejaVu Serif", serif;
        font-size: 28pt;
        font-weight: bold;
        color: #1b2040;
        letter-spacing: 2px;
        margin: 2mm 0 4mm;
    }
    .intro {
        font-size: 11pt;
        color: #5f6580;
        margin: 0 0 3mm;
    }
    .recipient {
        font-family: "DejaVu Serif", serif;
        font-size: 26pt;
        font-weight: bold;
        color: #4f3ccc;
        display: inline-block;
        border-bottom: 2px solid #c99a2e;
        padding: 0 12mm 2mm;
        margin: 2mm 0 5mm;
    }
    .statement {
        font-size: 11.5pt;
        color: #2d3250;
        line-height: 1.65;
        max-width: 210mm;
        margin: 0 auto 6mm;
    }
    .event-name {
        font-weight: bold;
        color: #1b2040;
    }

    .footer-table {
        width: 100%;
        border-collapse: collapse;
        position: absolute;
        left: 0;
        right: 0;
        bottom: 13mm;
        padding: 0 18mm;
    }
    .footer-table td {
        width: 33.33%;
        vertical-align: bottom;
        text-align: center;
        padding: 0 6mm;
    }
    .sig-line {
        border-top: 1.5px solid #1b2040;
        padding-top: 2.5mm;
        font-size: 9.5pt;
        font-weight: bold;
        color: #1b2040;
    }
    .sig-role {
        font-size: 8pt;
        color: #5f6580;
        margin-top: 1mm;
    }
    .meta-strip {
        position: absolute;
        left: 18mm;
        right: 18mm;
        bottom: 4.5mm;
        font-size: 7.5pt;
        color: #6c728d;
    }
    .meta-strip table { width: 100%; border-collapse: collapse; }
    .meta-strip td:first-child { text-align: left; }
    .meta-strip td:last-child { text-align: right; }
</style>
</head>
<body>
<div class="sheet">
    <div class="outer-frame">
        <div class="inner-frame">
            <div class="corner corner-tl"></div>
            <div class="corner corner-tr"></div>
            <div class="corner corner-bl"></div>
            <div class="corner corner-br"></div>

            @if ($certificate->isRevoked())
                <div class="watermark">REVOKED</div>
            @endif

            <div class="logo-wrap">
                <table class="seal-table">
                    <tr><td class="seal-circle">CE</td></tr>
                </table>
                <div class="institution">{{ $institutionName }}</div>
                <div class="subtitle">{{ $institutionSubtitle }}</div>
            </div>

            <div class="divider"></div>

            <div class="heading">CERTIFICATE OF PARTICIPATION</div>
            <p class="intro">This is to proudly certify that</p>

            <div class="recipient">{{ $certificate->student_name }}</div>

            <p class="statement">
                has actively participated in and successfully completed the cultural event<br>
                <span class="event-name">&ldquo;{{ $certificate->event_name }}&rdquo;</span><br>
                held on <strong>{{ $certificate->event_date->format('d F Y') }}</strong>.
                We appreciate their enthusiastic participation and contribution to the event.
            </p>

            <table class="footer-table">
                <tr>
                    <td>
                        <div class="sig-line">{{ $certificate->issued_at->format('d M Y') }}</div>
                        <div class="sig-role">Date of Issue</div>
                    </td>
                    <td>
                        <div style="font-size:8pt;color:#b48528;font-weight:bold;letter-spacing:1px;text-transform:uppercase;margin-bottom:2mm;">
                            Verified Digital Record
                        </div>
                        <div class="sig-line">{{ $certificate->certificate_number }}</div>
                        <div class="sig-role">Certificate ID</div>
                    </td>
                    <td>
                        <div class="sig-line">{{ $certificate->organizer_name }}</div>
                        <div class="sig-role">Authorized Event Organizer</div>
                    </td>
                </tr>
            </table>

            <div class="meta-strip">
                <table>
                    <tr>
                        <td>Status: <strong>{{ strtoupper($certificate->status) }}</strong></td>
                        <td>Verify authenticity at: {{ $verifyUrl }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>
