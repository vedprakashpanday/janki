<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css">
    <!-- English + Hindi Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=Hind:wght@400;600;700&family=Mukta:wght@400;600;700;800&family=Noto+Sans+Devanagari:wght@400;600;700;800&family=Poppins:wght@400;600;700;800&family=Roboto:wght@400;500;700;900&family=Tiro+Devanagari+Hindi&display=swap"
        rel="stylesheet">
    <title>ID Card - {{ $data['name'] }}</title>
    <style>
        :root {
            --card-w: 5.5cm;
            --card-h: 8.6cm;
            --card-border: 0.04cm;
            --card-font: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* EDITOR TOOLBAR (Sirf screen par dikhega, print me hide) */
        .editor-toolbar {
            background: #ffffff;
            padding: 12px 16px;
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12);
            margin-bottom: 20px;
            width: 100%;
            max-width: 980px;
        }

        .toolbar-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .toolbar-divider {
            border-top: 1px solid #e2e8f0;
            margin: 10px 0;
        }

        .control-chip {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 5px 9px;
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 600;
            color: #334155;
        }

        .control-chip select,
        .control-chip input[type="range"] {
            font-size: 12px;
        }

        /* A4 PRINT SHEET PREVIEW WRAPPER */
        .a4-sheet {
            background: #ffffff;
            padding: 1cm;
            border-radius: 10px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            display: flex;
            justify-content: center;
            align-items: flex-start;
        }

        /* SIDE BY SIDE CONTAINER */
        .card-container {
            display: flex;
            flex-direction: row;
            flex-wrap: nowrap;
            justify-content: center;
            align-items: flex-start;
            gap: 0;
            max-width: none;
            width: fit-content;
            position: relative;
        }

        .card-container.fold-mode {
            gap: 0;
        }

        .card-container.fold-mode .front-side {
            border-top-right-radius: 0.08cm;
            border-bottom-right-radius: 0.08cm;
            border-right: 0.02cm dashed #444;
        }

        .card-container.fold-mode .back-side {
            border-top-left-radius: 0.08cm;
            border-bottom-left-radius: 0.08cm;
            border-left: none;
        }

        .card-container.separate-mode {
            gap: 1cm;
        }

        .id-card {
            width: var(--card-w);
            height: var(--card-h);
            position: relative;
            overflow: hidden;
            border-radius: 0.25cm;
            transition: width 0.15s ease, height 0.15s ease;
            border: #000 solid 0.02cm;
            flex-shrink: 0;
            box-sizing: border-box;
            font-family: var(--card-font) !important;
        }

        .front,
        .back {
            background-color: #2610b5;
            border: var(--card-border) solid black;
            position: relative;
            width: 100%;
            height: 100%;
            overflow: visible;
            border-radius: 0.23cm;
            padding: 0.33cm;
            color: white;
            box-sizing: border-box;
            font-family: var(--card-font) !important;
        }

        .content-layer {
            position: relative;
            z-index: 10;
            height: 100%;
            box-sizing: border-box;
        }

        .header {
            border-radius: 0.16cm;
            margin-top: 0.2cm;
            text-align: center;
            margin-bottom: 0.1cm;
            padding: 0;
        }

        .header img {
            border: 0.02cm solid black;
            border-radius: 0.16cm;
            height: 1.25cm;
            max-height: none;
            object-fit: cover;
            text-align: center;
            width: 4cm;
            background: white;
            display: inline-block;
            cursor: pointer;
        }

        /* FIXED HEIGHT SLOT: ISO rahe ya na rahe, niche ke elements apni exact jagah par rahenge */
        .iso-slot {
            display: block;
            height: 0.28cm;
            line-height: 0.28cm;
            overflow: hidden;
            margin-top: 0.02cm;
        }

        .iso-caption {
            color: red;
            font-size: 5.5px;
            font-weight: bold;
            display: inline-block;
            line-height: 1.1;
        }

        .photo {
            width: 3.3cm;
            height: 3.3cm;
            border-radius: 50%;
            border: 0.07cm solid white;
            box-shadow: 0 0.13cm 0.33cm rgba(0, 0, 0, 0.4);
            display: block;
            margin: 0 auto 0.32cm;
            object-fit: cover;
            cursor: pointer;
            background: #fff;
        }

        .info-list {
            list-style: none;
            padding: 0;
            margin: 3px 0px;
            text-align: center;
        }

        img,
        svg {
            vertical-align: top;
        }

        .info-list li {
            margin-bottom: 0.05cm;
            font-size: 0.21cm;
        }

        .info-list li:nth-child(1) h1 {
            font-size: 0.33cm;
            font-weight: 800;
            margin: 0 0 0.09cm 0;
        }

        .info-list li:nth-child(2) {
            font-size: 0.25cm;
            font-weight: 700;
        }

        .shape {
            position: absolute;
            background: white;
            border-radius: 50%;
            z-index: 1;
        }

        .shape.main {
            width: 167%;
            height: 79%;
            border: 0.09cm solid black;
            left: -9%;
            top: 46.5%;
        }

        .shape.secondary {
            width: 125%;
            height: 77%;
            left: -43.6%;
            top: -30.2%;
        }

        .back .shape.main {
            right: -12.7%;
            left: auto;
        }

        .back .shape.secondary {
            right: -43.6%;
            left: auto;
        }

        /* ORIGINAL DETAILS BOX POSITION & SPACING */
        .details-box {
            background-color: white;
            color: black;
            font-weight: 500;
            border: 0.015cm solid black;
            border-radius: 0.08cm;
            padding: 0.20cm 0.15cm;
            margin: 0.48cm auto 0.20cm;
            font-size: 0.17cm;
            letter-spacing: 0.0001cm;
            line-height: 2.2;
            list-style: none;
            width: 4.8cm;
            max-width: 100%;
            box-sizing: border-box;
            text-align: left;
            box-shadow: 0 0.02cm 0.05cm rgba(0, 0, 0, 0.2);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .details-box li {
            display: flex;
            margin-bottom: 0.015cm;
            align-items: flex-start;
            flex: 1;
        }

        .details-box .label {
            width: 1.55cm;
            display: inline-block;
            text-align: left;
            flex-shrink: 0;
            font-size: 7px;
        }

        .details-box .value {
            font-weight: 700;
            flex: 1;
            margin-left: 0.05cm;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-size: 7px;
        }

        /* ORIGINAL CEO SIGNATURE POSITION (White area ke andar) */
        .signature-box {
            position: relative;
            margin-left: 2.7cm;
            width: fit-content;
            text-align: center;
            z-index: 20;
            border-radius: 50%;
        }

        .signature-box img {
            width: 1.8cm;
            height: 0.8cm;
            margin-top: 0.1cm;
            object-fit: contain;
            mix-blend-mode: multiply;
            margin-bottom: -0.2cm;
            filter: brightness(1.11);
        }

        .signature-text {
            font-size: 0.16cm;
            color: #000;
            margin-top: 0.05cm;
            font-weight: bold;
            border-top: 1px solid #000;
            padding-top: 0.03cm;
        }

        /* BACK ADDRESS BLOCK (H.O. & B.O. AUTO-ADJUST) */
        .back-footer-block {
            width: 100%;
            text-align: center;
            z-index: 15;
            position: relative;
            margin-top: 0.4cm;
        }

        .back-address-list {
            list-style: none;
            padding: 0;
            margin: 1px 0 0 0;
            color: #2610b5;
            text-align: center;
        }

        .back-address-list li {
            line-height: 1.2;
            margin-bottom: 1.5px;
            word-break: break-word;
        }

        .addr-line {
            font-size: 6.5px;
            font-weight: 600;
            color: #2610b5;
        }

        .back-side.has-bo .addr-line {
            font-size: 5.8px;
            line-height: 1.15;
        }

        .addr-prefix {
            color: red;
            font-weight: 800;
        }

        .back-email-line {
            font-size: 6.5px;
            font-weight: 600;
            color: #2610b5;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .back-contact-line {
            font-size: 7.2px;
            font-weight: 700;
            color: blue;
            margin-bottom: 0 !important;
        }

        /* CROPPER MODAL STYLES */
        .cropper-stage {
            width: 100%;
            height: 380px;
            background: #1e293b;
            border-radius: 8px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .cropper-stage img {
            max-width: 100%;
            display: block;
        }

        .cropper-circle-mode .cropper-view-box,
        .cropper-circle-mode .cropper-face {
            border-radius: 50%;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 10mm;
            }

            body {
                padding: 0 !important;
                margin: 0 !important;
                background: #fff !important;
                display: block !important;
                min-height: auto !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .editor-toolbar,
            .no-print,
            .modal,
            .modal-backdrop,
            button {
                display: none !important;
            }

            .a4-sheet {
                padding: 0 !important;
                margin: 0 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                background: transparent !important;
                display: flex !important;
                justify-content: center !important;
            }

            .card-container {
                display: flex !important;
                flex-direction: row !important;
                flex-wrap: nowrap !important;
                max-width: none !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }

            .card-container.fold-mode {
                gap: 0 !important;
            }

            .card-container.separate-mode {
                gap: 1cm !important;
            }

            .front,
            .back {
                background-color: #2610b5 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                position: relative !important;
                z-index: 1 !important;
            }

            .shape {
                z-index: 10 !important;
                background-color: white !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .content-layer {
                z-index: 20 !important;
                position: relative !important;
            }
        }
    </style>

    <script>
        if (window.self !== window.top) {
            document.write(`
                <style>
                    .editor-toolbar, .print-btn-container, button { display: none !important; }
                    @media print { body { display: none !important; } }
                </style>
            `);
            document.addEventListener('contextmenu', e => e.preventDefault());
            document.addEventListener('keydown', e => {
                if (e.key === 'PrintScreen' || (e.ctrlKey && (e.key === 'p' || e.key === 'P' || e.key === 's'))) {
                    e.preventDefault();
                }
            });
        }
    </script>
</head>

<body>
    @php
        $isoNo = trim((string) ($data['iso_no'] ?? ''));
        $cinNo = trim((string) ($data['cin_no'] ?? ''));
        $hoAddress = trim((string) ($data['ho_address'] ?? ($data['company_address'] ?? '')));
        $boAddress = trim((string) ($data['bo_address'] ?? ''));
        $hasBo = !empty($boAddress);
    @endphp

    <!-- TOP EDITOR & PRINT TOOLBAR (Print me auto-hide) -->
    <div class="editor-toolbar no-print">
        <!-- ROW 1: Photo/Logo Edit + Layout + Save + Print -->
        <div class="toolbar-row">
            <button type="button" class="btn btn-outline-primary btn-sm fw-bold" onclick="openImageEditor('photo')">
                <i class="fas fa-user-edit me-1"></i> Edit Photo
            </button>

            <button type="button" class="btn btn-outline-dark btn-sm fw-bold" onclick="openImageEditor('logo')">
                <i class="fas fa-image me-1"></i> Edit Company Logo
            </button>

            <div class="btn-group btn-group-sm" role="group">
                <input type="radio" class="btn-check" name="layoutMode" id="modeFold" autocomplete="off" checked
                    onchange="setLayoutMode('fold')">
                <label class="btn btn-outline-success fw-bold" for="modeFold">
                    <i class="fas fa-book-open me-1"></i> Fold (0 Gap)
                </label>

                <input type="radio" class="btn-check" name="layoutMode" id="modeSeparate" autocomplete="off"
                    onchange="setLayoutMode('separate')">
                <label class="btn btn-outline-secondary fw-bold" for="modeSeparate">
                    <i class="fas fa-columns me-1"></i> Separate (1cm)
                </label>
            </div>

            <button type="button" class="btn btn-success btn-sm fw-bold" id="btnSaveServerSettings"
                onclick="saveSettingsToServer(false)">
                <i class="fas fa-cloud-upload-alt me-1"></i> Save Permanently (All Users)
            </button>

            <button type="button" class="btn btn-outline-danger btn-sm fw-bold" onclick="resetServerSettings()"
                title="Saved logo &amp; settings ko default par reset karein">
                <i class="fas fa-undo me-1"></i> Reset Default
            </button>

            <button type="button" onclick="window.print()" class="btn btn-sm fw-bold text-white px-3"
                style="background: #2610b5;">
                <i class="fas fa-print me-1"></i> Print ID Card (A4)
            </button>
        </div>

        <div class="toolbar-divider"></div>

        <!-- ROW 2: Font Face, Text Case, Text Size, Card Boundaries (Min 5.5cm x 8.6cm) -->
        <div class="toolbar-row">
            <div class="control-chip">
                <i class="fas fa-font text-primary"></i>
                <span>Font:</span>
                <select id="ctrlFontFamily" class="form-select form-select-sm py-0" style="width: 155px;"
                    onchange="applyTypographyAndBounds()">
                    <option value="Segoe UI">Segoe UI (Default)</option>
                    <option value="Poppins">Poppins</option>
                    <option value="Roboto">Roboto</option>
                    <option value="Noto Sans Devanagari">Hindi - Noto Sans</option>
                    <option value="Hind">Hindi - Hind</option>
                    <option value="Mukta">Hindi - Mukta</option>
                    <option value="Tiro Devanagari Hindi">Hindi - Tiro Classic</option>
                </select>
            </div>

            <div class="control-chip">
                <i class="fas fa-text-height text-info"></i>
                <span>Case:</span>
                <select id="ctrlTextCase" class="form-select form-select-sm py-0" style="width: 125px;"
                    onchange="applyTypographyAndBounds()">
                    <option value="default">Original (Camel)</option>
                    <option value="uppercase">UPPERCASE</option>
                    <option value="lowercase">lowercase</option>
                    <option value="title">Title Case</option>
                    <option value="camel">camelCase</option>
                    <option value="snake">snake_case</option>
                </select>
            </div>

            <div class="control-chip">
                <span>Text Size: <strong id="lblTextScale" class="text-primary">100%</strong></span>
                <input type="range" id="ctrlTextScale" min="70" max="150" step="2" value="100"
                    style="width: 85px;" oninput="applyTypographyAndBounds()">
            </div>

            <div class="control-chip">
                <span>Card W: <strong id="lblCardW" class="text-success">5.50 cm</strong></span>
                <input type="range" id="ctrlCardW" min="5.5" max="9.0" step="0.05" value="5.5"
                    style="width: 80px;" oninput="applyTypographyAndBounds()">
            </div>

            <div class="control-chip">
                <span>Card H: <strong id="lblCardH" class="text-success">8.60 cm</strong></span>
                <input type="range" id="ctrlCardH" min="8.6" max="13.0" step="0.05" value="8.6"
                    style="width: 80px;" oninput="applyTypographyAndBounds()">
            </div>

            <div class="control-chip">
                <span>Border: <strong id="lblCardBorder" class="text-danger">0.04 cm</strong></span>
                <input type="range" id="ctrlCardBorder" min="0" max="0.18" step="0.01"
                    value="0.04" style="width: 70px;" oninput="applyTypographyAndBounds()">
            </div>
        </div>
    </div>

    <div class="a4-sheet">
        <div class="card-container fold-mode" id="cardContainer">
            <!-- FRONT SIDE -->
            <div class="id-card front-side">
                <div class="front">
                    <div class="content-layer" id="frontContentLayer">
                        <div class="header">
                            <img src="{{ $data['company_logo'] }}" alt="Company Logo" class="card-company-logo"
                                title="Click to Edit Logo" onclick="openImageEditor('logo')">
                            <div class="iso-slot">
                                @if ($isoNo !== '')
                                    <span class="iso-caption card-text-node">(An ISO {{ $isoNo }} Certified
                                        Company)</span>
                                @else
                                    <span class="iso-caption" style="visibility: hidden;">&nbsp;</span>
                                @endif
                            </div>
                        </div>

                        <img src="{{ $data['photo_url'] }}" alt="{{ $data['name'] }}" class="photo"
                            id="cardStaffPhoto" title="Click to Edit Photo" onclick="openImageEditor('photo')">

                        <ul class="info-list">
                            <li>
                                <h1 class="card-text-node auto-fit-line" style="color: red;">{{ $data['name'] }}</h1>
                            </li>

                            <li class="card-text-node auto-fit-line" style="color: #2610b5;">
                                {{ $data['designation'] }}</li>

                            <li class="card-text-node"
                                style="color: #2610b5; border-top: 0.013cm solid #2610b5; border-bottom: 0.013cm solid #2610b5;">
                                {{ $data['code_label'] }} - {{ $data['id'] }}
                            </li>

                            <li class="card-text-node auto-fit-line"
                                style="color: red; margin-bottom: 0; font-weight: 800; font-size: 8px; width: 100%; white-space: nowrap; display: block;">
                                {{ strtoupper($data['company_name']) }}
                            </li>

                            @if ($cinNo !== '')
                                <li class="card-text-node" style="color: black; font-weight: 600; font-size: 7px;">
                                    CIN NO.: {{ $cinNo }}
                                </li>
                            @endif

                            <li class="card-text-node" style="color: blue; font-weight: 600;">
                                Contact No. - {{ $data['mobile'] }}@if (!empty($data['company_phone']))
                                    / 9031079721
                                @endif
                            </li>
                        </ul>
                    </div>
                    <div class="shape main"></div>
                    <div class="shape secondary"></div>
                </div>
            </div>

            <!-- BACK SIDE -->
            <div class="id-card back-side {{ $hasBo ? 'has-bo' : '' }}">
                <div class="back">
                    <div class="content-layer" id="backContentLayer">
                        <div class="header">
                            <img src="{{ $data['company_logo'] }}" alt="Company Logo" class="card-company-logo"
                                title="Click to Edit Logo" onclick="openImageEditor('logo')">
                            <div class="iso-slot">
                                @if ($isoNo !== '')
                                    <span class="iso-caption card-text-node">(An ISO {{ $isoNo }} Certified
                                        Company)</span>
                                @else
                                    <span class="iso-caption" style="visibility: hidden;">&nbsp;</span>
                                @endif
                            </div>
                        </div>

                        <ul class="details-box" id="backDetailsBox">
                            <li>
                                <span class="label card-text-node">{{ $data['relation_label'] }}</span>
                                <span class="value card-text-node">: {{ $data['father_name'] }}</span>
                            </li>
                            <li>
                                <span class="label card-text-node">Date Of Birth</span>
                                <span class="value card-text-node">: {{ $data['dob'] }}</span>
                            </li>
                            <li>
                                <span class="label card-text-node">Aadhar No.</span>
                                <span class="value card-text-node">: {{ $data['aadhar'] }}</span>
                            </li>
                            <li>
                                <span class="label card-text-node">Blood Group</span>
                                <span class="value card-text-node">: {{ $data['blood_group'] }}</span>
                            </li>
                        </ul>

                        <div class="signature-box">
                            @if ($data['signature'])
                                <img src="{{ $data['signature'] }}" alt="CEO Signature">
                            @else
                                <img src="{{ asset('member_document/sign-removebg-preview.png') }}"
                                    alt="Authorised Signature">
                            @endif
                            <div class="signature-text card-text-node">Authorised Signatory</div>
                        </div>

                        <div class="back-footer-block" id="backFooterBlock">
                            <ul class="info-list" style="margin: 2px 0 0 0;">
                                <li class="card-text-node auto-fit-line"
                                    style="text-decoration: underline; color: red; font-size: 0.2cm; font-weight: 700; margin-bottom: 0; white-space: nowrap; display: block;">
                                    {{ strtoupper($data['company_name']) }}
                                </li>
                                @if ($cinNo !== '')
                                    <li class="card-text-node addr-auto-fit"
                                        style="color: black; font-size: 0.16cm; font-weight: 700; margin-top: 0; margin-bottom: 1px;">
                                        CIN No.: {{ $cinNo }}
                                    </li>
                                @endif
                            </ul>

                            <ol class="back-address-list" id="backAddressList">
                                @if ($hoAddress !== '')
                                    <li class="addr-line addr-auto-fit">
                                        <span class="addr-prefix">H.O :-</span>
                                        <span class="card-text-node">{{ $hoAddress }}</span>
                                    </li>
                                @endif

                                @if ($boAddress !== '')
                                    <li class="addr-line addr-auto-fit">
                                        <span class="addr-prefix">B.O :-</span>
                                        <span class="card-text-node">{{ $boAddress }}</span>
                                    </li>
                                @endif

                                <li class="back-email-line addr-auto-fit">
                                    <span class="card-text-node">Email: {{ $data['company_email'] }}</span>
                                </li>

                                <li class="back-contact-line addr-auto-fit">
                                    <span class="card-text-node">Contact No. - {{ $data['mobile'] }}@if (!empty($data['company_phone']))
                                            / 9031079721
                                        @endif
                                    </span>
                                </li>
                            </ol>
                        </div>
                    </div>
                    <div class="shape main"></div>
                    <div class="shape secondary"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- IMAGE CROP & RESIZE EDITOR MODAL -->
    <div class="modal fade no-print" id="imageEditorModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-dark text-white py-2">
                    <h6 class="modal-title fw-bold mb-0" id="editorModalTitle">
                        <i class="fas fa-crop-alt me-2 text-warning"></i> Edit Image
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="cropper-stage mb-3" id="cropperStage">
                        <img id="cropperImage" src="" alt="Editor Preview">
                    </div>

                    <!-- Controls -->
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-primary fw-bold" onclick="cropZoom(0.1)">
                                <i class="fas fa-search-plus"></i> Zoom In
                            </button>
                            <button type="button" class="btn btn-outline-primary fw-bold" onclick="cropZoom(-0.1)">
                                <i class="fas fa-search-minus"></i> Zoom Out
                            </button>
                            <button type="button" class="btn btn-outline-secondary" onclick="cropRotate(-90)">
                                <i class="fas fa-undo"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" onclick="cropRotate(90)">
                                <i class="fas fa-redo"></i>
                            </button>
                            <button type="button" class="btn btn-outline-dark" onclick="cropReset()">
                                <i class="fas fa-sync-alt"></i> Reset
                            </button>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <div class="form-check form-switch mb-0 d-none" id="freeRatioWrap">
                                <input class="form-check-input" type="checkbox" id="logoFreeRatioToggle"
                                    onchange="toggleLogoAspectRatio()">
                                <label class="form-check-label small fw-bold" for="logoFreeRatioToggle">Free
                                    Crop</label>
                            </div>

                            <label class="btn btn-sm btn-outline-success fw-bold mb-0" style="cursor: pointer;">
                                <i class="fas fa-upload me-1"></i> Change File
                                <input type="file" id="localFilePicker" accept="image/*" class="d-none">
                            </label>
                        </div>
                    </div>

                    <!-- RESIZE CONTROLS (Image Scale + Card Box Size) -->
                    <div class="p-2 bg-light border rounded">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-5">
                                <div class="d-flex justify-content-between small fw-bold">
                                    <span>Image Width: <span id="imgWidthVal" class="text-primary">100%</span></span>
                                    <label class="mb-0" style="cursor:pointer;">
                                        <input type="checkbox" id="lockScaleRatio" class="form-check-input me-1"
                                            checked>
                                        Lock Ratio
                                    </label>
                                </div>
                                <input type="range" id="imgScaleXRange" class="form-range" min="20"
                                    max="200" step="2" value="100" oninput="onImageScaleInput('x')">
                            </div>

                            <div class="col-md-4">
                                <div class="small fw-bold">
                                    Image Height: <span id="imgHeightVal" class="text-primary">100%</span>
                                </div>
                                <input type="range" id="imgScaleYRange" class="form-range" min="20"
                                    max="200" step="2" value="100" oninput="onImageScaleInput('y')">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-bold mb-1">Fit Mode</label>
                                <select id="imageFitMode" class="form-select form-select-sm">
                                    <option value="cover">Cover (Fill Box)</option>
                                    <option value="contain">Contain (Full Fit)</option>
                                    <option value="fill">Stretch (Exact Size)</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <div class="small fw-bold">
                                    <span id="boxWidthLabel">Box Width</span>:
                                    <span id="boxWidthVal" class="text-success">3.30 cm</span>
                                </div>
                                <input type="range" id="boxWidthRange" class="form-range" min="2.2"
                                    max="4.2" step="0.05" value="3.3" oninput="onBoxSizeInput()">
                            </div>

                            <div class="col-md-6" id="boxHeightWrap">
                                <div class="small fw-bold">
                                    Box Height: <span id="boxHeightVal" class="text-success">1.25 cm</span>
                                </div>
                                <input type="range" id="boxHeightRange" class="form-range" min="0.7"
                                    max="2.2" step="0.05" value="1.25" oninput="onBoxSizeInput()">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2 bg-light d-flex justify-content-between">
                    <small class="text-muted fw-semibold" id="logoPersistHint"></small>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-secondary btn-sm px-3"
                            data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary btn-sm px-3 fw-bold"
                            onclick="applyEditedImage(false)">
                            <i class="fas fa-check me-1"></i> Apply Preview
                        </button>
                        <button type="button" class="btn btn-success btn-sm px-3 fw-bold d-none"
                            id="btnApplyAndSaveLogo" onclick="applyEditedImage(true)">
                            <i class="fas fa-cloud-upload-alt me-1"></i> Apply &amp; Save Logo Permanently
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js"></script>

    <script>
        const companyId = @json($data['company_id'] ?? 1);
        const originalPhotoUrl = @json($data['photo_url']);
        const originalCompanyLogoUrl = @json($data['original_company_logo'] ?? $data['company_logo']);
        const savedSettings = @json($data['saved_settings'] ?? []);

        const urlParams = new URLSearchParams(window.location.search);
        const apiToken = urlParams.get('token') ||
            localStorage.getItem('admin_token') ||
            localStorage.getItem('emp_token') ||
            localStorage.getItem('member_token') ||
            localStorage.getItem('mem_token') ||
            '';

        let workingPhotoSource = originalPhotoUrl;
        let workingLogoSource = @json($data['company_logo']);
        let pendingLogoBase64 = null;

        const DEFAULT_PHOTO_SIZE = 3.3;
        const DEFAULT_LOGO_W = 4.0;
        const DEFAULT_LOGO_H = 1.25;

        let cardState = {
            photo: {
                size: DEFAULT_PHOTO_SIZE,
                fit: 'cover'
            },
            logo: {
                w: parseFloat(savedSettings.logo_width_cm) || DEFAULT_LOGO_W,
                h: parseFloat(savedSettings.logo_height_cm) || DEFAULT_LOGO_H,
                fit: savedSettings.logo_fit_mode || 'cover'
            }
        };

        let currentEditTarget = 'photo';
        let cropperInstance = null;
        const editorModalEl = document.getElementById('imageEditorModal');
        const editorModal = new bootstrap.Modal(editorModalEl);
        const cropperImgEl = document.getElementById('cropperImage');
        const cropperStageEl = document.getElementById('cropperStage');

        // ============================================================
        // 1. TEXT CASE, FONT FACE, TEXT SIZE, CARD BOUNDARIES & AUTO-FIT
        // ============================================================
        function initTextNodeBaselines() {
            document.querySelectorAll('.card-text-node').forEach(el => {
                if (!el.dataset.origText) {
                    el.dataset.origText = el.textContent.replace(/\s+/g, ' ').trim();
                }
                if (!el.dataset.baseFs) {
                    el.dataset.baseFs = parseFloat(window.getComputedStyle(el).fontSize) || 10;
                }
            });
            document.querySelectorAll('.addr-auto-fit').forEach(el => {
                if (!el.dataset.baseFs) {
                    el.dataset.baseFs = parseFloat(window.getComputedStyle(el).fontSize) || 6.5;
                }
            });
        }

        function transformTextCase(str, mode) {
            if (!str || mode === 'default') return str;
            if (mode === 'uppercase') return str.toUpperCase();
            if (mode === 'lowercase') return str.toLowerCase();
            if (mode === 'title') {
                return str.toLowerCase().replace(/\b\w/g, c => c.toUpperCase());
            }
            if (mode === 'camel') {
                const words = str.trim().split(/[\s_\-]+/).filter(Boolean);
                return words.map((w, idx) => {
                    const lower = w.toLowerCase();
                    return idx === 0 ? lower : lower.charAt(0).toUpperCase() + lower.slice(1);
                }).join('');
            }
            if (mode === 'snake') {
                return str.trim().toLowerCase().replace(/[\s\-]+/g, '_').replace(/_+/g, '_');
            }
            return str;
        }

        function autoFitCardLayout() {
            // 1. Single-line elements (Name, Designation, Company Name) ko width me fit karein
            document.querySelectorAll('.auto-fit-line').forEach(el => {
                let fs = parseFloat(window.getComputedStyle(el).fontSize) || 8;
                let guard = 0;
                while (el.scrollWidth > el.clientWidth + 1 && fs > 5.0 && guard < 40) {
                    fs -= 0.25;
                    el.style.fontSize = fs.toFixed(2) + 'px';
                    guard++;
                }
            });

            // 2. Back side footer address auto-fit (Sirf bottom address shrink hoga, Details Box aur Signature apni exact jagah par rahenge)
            const backLayer = document.getElementById('backContentLayer');
            if (backLayer) {
                const addrItems = backLayer.querySelectorAll('.addr-auto-fit');
                let guard = 0;
                while (backLayer.scrollHeight > backLayer.clientHeight + 1 && guard < 40) {
                    let shrunkAny = false;
                    addrItems.forEach(item => {
                        let curFs = parseFloat(window.getComputedStyle(item).fontSize) || 6.2;
                        if (curFs > 4.4) {
                            let nextFs = Math.max(4.4, curFs - 0.2);
                            item.style.fontSize = nextFs.toFixed(2) + 'px';
                            item.querySelectorAll('.card-text-node, .addr-prefix').forEach(sp => {
                                sp.style.fontSize = nextFs.toFixed(2) + 'px';
                            });
                            shrunkAny = true;
                        }
                    });
                    if (!shrunkAny) break;
                    guard++;
                }
            }

            // 3. Front side overflow protection
            const frontLayer = document.getElementById('frontContentLayer');
            if (frontLayer) {
                const frontItems = frontLayer.querySelectorAll('.info-list .card-text-node');
                let guard = 0;
                while (frontLayer.scrollHeight > frontLayer.clientHeight + 1 && guard < 25) {
                    let shrunkAny = false;
                    frontItems.forEach(item => {
                        let curFs = parseFloat(window.getComputedStyle(item).fontSize) || 8;
                        if (curFs > 5.5) {
                            item.style.fontSize = (curFs - 0.25).toFixed(2) + 'px';
                            shrunkAny = true;
                        }
                    });
                    if (!shrunkAny) break;
                    guard++;
                }
            }
        }

        function applyTypographyAndBounds() {
            const fontFam = document.getElementById('ctrlFontFamily').value;
            const textCase = document.getElementById('ctrlTextCase').value;
            const textScale = parseInt(document.getElementById('ctrlTextScale').value, 10) || 100;
            const cardW = Math.max(5.5, parseFloat(document.getElementById('ctrlCardW').value) || 5.5);
            const cardH = Math.max(8.6, parseFloat(document.getElementById('ctrlCardH').value) || 8.6);
            const cardBorder = parseFloat(document.getElementById('ctrlCardBorder').value);
            const safeBorder = isNaN(cardBorder) ? 0.04 : cardBorder;

            document.getElementById('lblTextScale').textContent = textScale + '%';
            document.getElementById('lblCardW').textContent = cardW.toFixed(2) + ' cm';
            document.getElementById('lblCardH').textContent = cardH.toFixed(2) + ' cm';
            document.getElementById('lblCardBorder').textContent = safeBorder.toFixed(2) + ' cm';

            const root = document.documentElement;
            root.style.setProperty('--card-w', cardW + 'cm');
            root.style.setProperty('--card-h', cardH + 'cm');
            root.style.setProperty('--card-border', safeBorder + 'cm');
            root.style.setProperty('--card-font', `'${fontFam}', 'Segoe UI', sans-serif`);

            document.querySelectorAll('.addr-auto-fit').forEach(el => {
                const baseFs = parseFloat(el.dataset.baseFs) || 6.5;
                const scaled = ((baseFs * textScale) / 100).toFixed(2) + 'px';
                el.style.fontSize = scaled;
                el.querySelectorAll('.addr-prefix').forEach(p => p.style.fontSize = scaled);
            });

            document.querySelectorAll('.card-text-node').forEach(el => {
                const orig = el.dataset.origText ?? el.textContent;
                const baseFs = parseFloat(el.dataset.baseFs) || 10;
                el.textContent = transformTextCase(orig, textCase);
                el.style.fontSize = ((baseFs * textScale) / 100).toFixed(2) + 'px';
            });

            autoFitCardLayout();
        }

        function applySavedLogoBox() {
            document.querySelectorAll('.card-company-logo').forEach(img => {
                img.style.width = cardState.logo.w + 'cm';
                img.style.height = cardState.logo.h + 'cm';
                img.style.objectFit = cardState.logo.fit;
            });
        }

        window.addEventListener('DOMContentLoaded', function() {
            initTextNodeBaselines();

            document.getElementById('ctrlFontFamily').value = savedSettings.font_family || 'Segoe UI';
            document.getElementById('ctrlTextCase').value = savedSettings.text_case || 'default';
            document.getElementById('ctrlTextScale').value = savedSettings.text_scale || 100;
            document.getElementById('ctrlCardW').value = Math.max(5.5, parseFloat(savedSettings.card_width_cm) ||
                5.5);
            document.getElementById('ctrlCardH').value = Math.max(8.6, parseFloat(savedSettings.card_height_cm) ||
                8.6);
            document.getElementById('ctrlCardBorder').value = (savedSettings.card_border_cm !== undefined) ?
                savedSettings.card_border_cm : 0.04;

            applySavedLogoBox();
            applyTypographyAndBounds();
        });

        window.addEventListener('load', autoFitCardLayout);
        window.addEventListener('beforeprint', autoFitCardLayout);

        function setLayoutMode(mode) {
            const container = document.getElementById('cardContainer');
            container.classList.remove('fold-mode', 'separate-mode');
            container.classList.add(mode === 'separate' ? 'separate-mode' : 'fold-mode');
        }

        // ============================================================
        // 2. PHOTO & LOGO CROP / ZOOM / RESIZE EDITOR
        // ============================================================
        function syncScaleLabels() {
            document.getElementById('imgWidthVal').textContent = document.getElementById('imgScaleXRange').value + '%';
            document.getElementById('imgHeightVal').textContent = document.getElementById('imgScaleYRange').value + '%';
        }

        function syncBoxLabels() {
            const w = parseFloat(document.getElementById('boxWidthRange').value) || 3.3;
            const h = parseFloat(document.getElementById('boxHeightRange').value) || 1.25;
            document.getElementById('boxWidthVal').textContent = w.toFixed(2) + ' cm';
            document.getElementById('boxHeightVal').textContent = h.toFixed(2) + ' cm';
        }

        function openImageEditor(target) {
            currentEditTarget = target;
            const titleEl = document.getElementById('editorModalTitle');
            const freeWrap = document.getElementById('freeRatioWrap');
            const freeToggle = document.getElementById('logoFreeRatioToggle');
            const boxWRange = document.getElementById('boxWidthRange');
            const boxHRange = document.getElementById('boxHeightRange');
            const boxHWrap = document.getElementById('boxHeightWrap');
            const boxWLabel = document.getElementById('boxWidthLabel');
            const fitSelect = document.getElementById('imageFitMode');
            const saveLogoBtn = document.getElementById('btnApplyAndSaveLogo');
            const hintEl = document.getElementById('logoPersistHint');

            document.getElementById('localFilePicker').value = '';
            document.getElementById('imgScaleXRange').value = 100;
            document.getElementById('imgScaleYRange').value = 100;
            document.getElementById('lockScaleRatio').checked = true;
            syncScaleLabels();

            if (target === 'photo') {
                titleEl.innerHTML = '<i class="fas fa-user-circle me-2 text-warning"></i> Edit &amp; Resize Staff Photo';
                cropperStageEl.classList.add('cropper-circle-mode');
                freeWrap.classList.add('d-none');
                saveLogoBtn.classList.add('d-none');
                hintEl.textContent = 'Photo adjustment sirf is print ke liye apply hoga.';

                boxWLabel.textContent = 'Photo Circle Size';
                boxWRange.min = 2.2;
                boxWRange.max = 4.2;
                boxWRange.value = cardState.photo.size;
                boxHWrap.classList.add('d-none');
                fitSelect.value = cardState.photo.fit;

                cropperImgEl.src = workingPhotoSource;
            } else {
                titleEl.innerHTML = '<i class="fas fa-image me-2 text-warning"></i> Edit &amp; Resize Company Logo';
                cropperStageEl.classList.remove('cropper-circle-mode');
                freeWrap.classList.remove('d-none');
                saveLogoBtn.classList.remove('d-none');
                freeToggle.checked = false;
                hintEl.textContent = '"Save Logo Permanently" se sabhi users ke liye yahi logo save ho jayega.';

                boxWLabel.textContent = 'Logo Box Width';
                boxWRange.min = 2.0;
                boxWRange.max = 4.8;
                boxWRange.value = cardState.logo.w;
                boxHWrap.classList.remove('d-none');
                boxHRange.min = 0.7;
                boxHRange.max = 2.2;
                boxHRange.value = cardState.logo.h;
                fitSelect.value = cardState.logo.fit;

                cropperImgEl.src = workingLogoSource;
            }

            syncBoxLabels();
            editorModal.show();
        }

        function initCropper() {
            if (cropperInstance) {
                cropperInstance.destroy();
                cropperInstance = null;
            }

            const isPhoto = currentEditTarget === 'photo';
            const logoRatio = cardState.logo.w / cardState.logo.h;

            cropperInstance = new Cropper(cropperImgEl, {
                aspectRatio: isPhoto ? 1 : logoRatio,
                viewMode: 0,
                dragMode: 'move',
                autoCropArea: 0.9,
                responsive: true,
                restore: false,
                guides: true,
                center: true,
                highlight: false,
                cropBoxMovable: true,
                cropBoxResizable: true,
                toggleDragModeOnDblclick: false,
            });
        }

        editorModalEl.addEventListener('shown.bs.modal', initCropper);
        editorModalEl.addEventListener('hidden.bs.modal', function() {
            if (cropperInstance) {
                cropperInstance.destroy();
                cropperInstance = null;
            }
        });

        function onImageScaleInput(axis) {
            const xInput = document.getElementById('imgScaleXRange');
            const yInput = document.getElementById('imgScaleYRange');
            const lock = document.getElementById('lockScaleRatio').checked;

            if (lock) {
                if (axis === 'x') yInput.value = xInput.value;
                else xInput.value = yInput.value;
            }
            syncScaleLabels();

            if (cropperInstance) {
                cropperInstance.scale(parseFloat(xInput.value) / 100, parseFloat(yInput.value) / 100);
            }
        }

        function onBoxSizeInput() {
            syncBoxLabels();
            if (!cropperInstance || currentEditTarget !== 'logo') return;

            const isFree = document.getElementById('logoFreeRatioToggle').checked;
            if (!isFree) {
                const w = parseFloat(document.getElementById('boxWidthRange').value) || DEFAULT_LOGO_W;
                const h = parseFloat(document.getElementById('boxHeightRange').value) || DEFAULT_LOGO_H;
                cropperInstance.setAspectRatio(w / h);
            }
        }

        function cropZoom(ratio) {
            if (cropperInstance) cropperInstance.zoom(ratio);
        }

        function cropRotate(deg) {
            if (cropperInstance) cropperInstance.rotate(deg);
        }

        function cropReset() {
            document.getElementById('imgScaleXRange').value = 100;
            document.getElementById('imgScaleYRange').value = 100;
            syncScaleLabels();

            if (currentEditTarget === 'photo') {
                document.getElementById('boxWidthRange').value = DEFAULT_PHOTO_SIZE;
                document.getElementById('imageFitMode').value = 'cover';
            } else {
                document.getElementById('boxWidthRange').value = DEFAULT_LOGO_W;
                document.getElementById('boxHeightRange').value = DEFAULT_LOGO_H;
                document.getElementById('imageFitMode').value = 'cover';
                document.getElementById('logoFreeRatioToggle').checked = false;
            }
            syncBoxLabels();

            if (cropperInstance) {
                cropperInstance.reset();
                cropperInstance.scale(1, 1);
                cropperInstance.setAspectRatio(currentEditTarget === 'photo' ? 1 : (DEFAULT_LOGO_W / DEFAULT_LOGO_H));
            }
        }

        function toggleLogoAspectRatio() {
            if (!cropperInstance || currentEditTarget !== 'logo') return;
            const isFree = document.getElementById('logoFreeRatioToggle').checked;
            const w = parseFloat(document.getElementById('boxWidthRange').value) || DEFAULT_LOGO_W;
            const h = parseFloat(document.getElementById('boxHeightRange').value) || DEFAULT_LOGO_H;
            cropperInstance.setAspectRatio(isFree ? NaN : (w / h));
        }

        document.getElementById('localFilePicker').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function(evt) {
                if (currentEditTarget === 'photo') workingPhotoSource = evt.target.result;
                else workingLogoSource = evt.target.result;
                cropperImgEl.src = evt.target.result;
                document.getElementById('imgScaleXRange').value = 100;
                document.getElementById('imgScaleYRange').value = 100;
                syncScaleLabels();
                initCropper();
            };
            reader.readAsDataURL(file);
        });

        function applyEditedImage(saveToServerNow = false) {
            if (!cropperInstance) return;

            const isPhoto = currentEditTarget === 'photo';
            const fitMode = document.getElementById('imageFitMode').value;

            if (isPhoto) {
                const sizeCm = parseFloat(document.getElementById('boxWidthRange').value) || DEFAULT_PHOTO_SIZE;
                cardState.photo = {
                    size: sizeCm,
                    fit: fitMode
                };

                const canvas = cropperInstance.getCroppedCanvas({
                    width: Math.round(sizeCm * 200),
                    height: Math.round(sizeCm * 200),
                    fillColor: '#ffffff',
                    imageSmoothingEnabled: true,
                    imageSmoothingQuality: 'high',
                });
                if (!canvas) return;

                const photoEl = document.getElementById('cardStaffPhoto');
                photoEl.src = canvas.toDataURL('image/png');
                photoEl.style.width = sizeCm + 'cm';
                photoEl.style.height = sizeCm + 'cm';
                photoEl.style.objectFit = fitMode;
                editorModal.hide();
                autoFitCardLayout();
            } else {
                const wCm = parseFloat(document.getElementById('boxWidthRange').value) || DEFAULT_LOGO_W;
                const hCm = parseFloat(document.getElementById('boxHeightRange').value) || DEFAULT_LOGO_H;
                cardState.logo = {
                    w: wCm,
                    h: hCm,
                    fit: fitMode
                };

                const canvas = cropperInstance.getCroppedCanvas({
                    width: Math.round(wCm * 200),
                    height: Math.round(hCm * 200),
                    fillColor: '#ffffff',
                    imageSmoothingEnabled: true,
                    imageSmoothingQuality: 'high',
                });
                if (!canvas) return;

                const dataUrl = canvas.toDataURL('image/png');
                pendingLogoBase64 = dataUrl;
                workingLogoSource = dataUrl;

                document.querySelectorAll('.card-company-logo').forEach(img => {
                    img.src = dataUrl;
                    img.style.width = wCm + 'cm';
                    img.style.height = hCm + 'cm';
                    img.style.objectFit = fitMode;
                });

                editorModal.hide();
                autoFitCardLayout();

                if (saveToServerNow) {
                    saveSettingsToServer(true);
                }
            }
        }

        // ============================================================
        // 3. SERVER PERSISTENCE (SAVE & RESET FOR ALL USERS)
        // ============================================================
        async function saveSettingsToServer(fromLogoSave = false) {
            const btn = document.getElementById('btnSaveServerSettings');
            const origHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Saving...';

            const payload = {
                company_id: companyId,
                logo_base64: pendingLogoBase64,
                logo_width_cm: cardState.logo.w,
                logo_height_cm: cardState.logo.h,
                logo_fit_mode: cardState.logo.fit,
                card_width_cm: Math.max(5.5, parseFloat(document.getElementById('ctrlCardW').value) || 5.5),
                card_height_cm: Math.max(8.6, parseFloat(document.getElementById('ctrlCardH').value) || 8.6),
                card_border_cm: parseFloat(document.getElementById('ctrlCardBorder').value) || 0.04,
                font_family: document.getElementById('ctrlFontFamily').value,
                text_case: document.getElementById('ctrlTextCase').value,
                text_scale: parseInt(document.getElementById('ctrlTextScale').value, 10) || 100,
            };

            try {
                const res = await fetch('/api/v1/id-cards/save-settings', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'Authorization': 'Bearer ' + apiToken,
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify(payload)
                });
                const json = await res.json();

                if (res.ok && json.status === 'success') {
                    pendingLogoBase64 = null;
                    if (json.logo_url) {
                        workingLogoSource = json.logo_url;
                        document.querySelectorAll('.card-company-logo').forEach(img => {
                            img.src = json.logo_url + '?v=' + Date.now();
                        });
                    }
                    alert(fromLogoSave ?
                        'Company Logo permanently save ho gaya! Ab sabhi users/systems par yahi logo dikhega.' :
                        'Company Logo aur Card Settings permanently save ho gayi hain!');
                } else {
                    alert(json.message || 'Save karne me error aayi!');
                }
            } catch (err) {
                console.error(err);
                alert('Server se connect nahi ho paya.');
            } finally {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }

        async function resetServerSettings() {
            if (!confirm('Kya aap is company ka saved logo aur card layout default par reset karna chahte hain?')) {
                return;
            }

            try {
                const res = await fetch('/api/v1/id-cards/reset-settings', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'Authorization': 'Bearer ' + apiToken,
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify({
                        company_id: companyId
                    })
                });
                const json = await res.json();
                if (res.ok && json.status === 'success') {
                    workingPhotoSource = originalPhotoUrl;
                    workingLogoSource = originalCompanyLogoUrl;
                    pendingLogoBase64 = null;

                    cardState = {
                        photo: {
                            size: DEFAULT_PHOTO_SIZE,
                            fit: 'cover'
                        },
                        logo: {
                            w: DEFAULT_LOGO_W,
                            h: DEFAULT_LOGO_H,
                            fit: 'cover'
                        }
                    };

                    const photoEl = document.getElementById('cardStaffPhoto');
                    photoEl.src = originalPhotoUrl;
                    photoEl.style.width = DEFAULT_PHOTO_SIZE + 'cm';
                    photoEl.style.height = DEFAULT_PHOTO_SIZE + 'cm';
                    photoEl.style.objectFit = 'cover';

                    document.querySelectorAll('.card-company-logo').forEach(img => {
                        img.src = originalCompanyLogoUrl;
                        img.style.width = DEFAULT_LOGO_W + 'cm';
                        img.style.height = DEFAULT_LOGO_H + 'cm';
                        img.style.objectFit = 'cover';
                    });

                    document.getElementById('ctrlFontFamily').value = 'Segoe UI';
                    document.getElementById('ctrlTextCase').value = 'default';
                    document.getElementById('ctrlTextScale').value = 100;
                    document.getElementById('ctrlCardW').value = 5.5;
                    document.getElementById('ctrlCardH').value = 8.6;
                    document.getElementById('ctrlCardBorder').value = 0.04;
                    applyTypographyAndBounds();

                    alert('Default logo aur settings restore ho gayi hain!');
                } else {
                    alert(json.message || 'Reset failed!');
                }
            } catch (err) {
                console.error(err);
                alert('Server error!');
            }
        }
    </script>
</body>

</html>
