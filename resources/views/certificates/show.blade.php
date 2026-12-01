@php
    $template = request('template') ?: \App\Models\Setting::getVal('certificate_template', 'acs_signature');
    $isAdminPreview = request()->routeIs('admin.certificates.preview');

    // Configurable Institution Branding & Content (defaults to Official ACS Signature Certificate)
    $institutionName = \App\Models\Setting::getVal('certificate_institution_name', 'ACADEMY OF COMMERCIAL & SUPPLY CHAIN-ACS');
    $tagline = \App\Models\Setting::getVal('certificate_tagline', 'LEARN .GROW.LEAD');
    $campusAddress = \App\Models\Setting::getVal('certificate_campus_address', 'Mirpur-Pallabi Campus • Dhaka, Bangladesh');
    $certTitle = \App\Models\Setting::getVal('certificate_title', 'CERTIFICATE OF APPRECIATION');
    $confermentText = \App\Models\Setting::getVal('certificate_conferment_text', 'This certificate is proudly presented to');
    $completionText = \App\Models\Setting::getVal('certificate_completion_text', 'Successfully participated in the training program, demonstrating active engagement and commitment to professional development.');
    $facultyEndorsement = \App\Models\Setting::getVal('certificate_faculty_endorsement', 'Delivered under the auspices of the ACS Academy Executive Faculty Board.');
    $primarySignatoryName = \App\Models\Setting::getVal('certificate_primary_signatory_name', 'Saidur Rahman');
    $primarySignatoryTitle = \App\Models\Setting::getVal('certificate_primary_signatory_title', 'ACS GOVORNING BODY');
    $primarySignatoryBoard = \App\Models\Setting::getVal('certificate_primary_signatory_board', 'ACS EXECUTIVE GOVORNING');
    $showSecondary = \App\Models\Setting::getVal('certificate_show_secondary_signature', '1') == '1';
    $secondarySignatoryName = \App\Models\Setting::getVal('certificate_secondary_signatory_name', 'Lead Trainer');
    $secondarySignatoryTitle = \App\Models\Setting::getVal('certificate_secondary_signatory_title', 'LEAD TRAINER');
    $sealText = \App\Models\Setting::getVal('certificate_seal_text', 'OFFICIAL SEAL • VERIFIED');
    $sealParts = explode('•', $sealText);
    $sealLine1 = trim($sealParts[0] ?? 'OFFICIAL SEAL');
    $sealLine2 = trim($sealParts[1] ?? 'VERIFIED');

    // Admin Customizer Toggles & Custom Logo Overrides
    $showSeal = \App\Models\Setting::getVal('certificate_show_seal', '1') == '1';
    $showSealLogo = \App\Models\Setting::getVal('certificate_show_seal_logo', '1') == '1';
    $showSealText = \App\Models\Setting::getVal('certificate_show_seal_text', '1') == '1';
    $showQrCode = \App\Models\Setting::getVal('certificate_show_qr_code', '1') == '1';
    $showWatermark = \App\Models\Setting::getVal('certificate_show_watermark', '1') == '1';
    $customLogoUrl = trim((string) \App\Models\Setting::getVal('certificate_logo_url', '/images/logo.png'));
    $customSealLogoUrl = trim((string) \App\Models\Setting::getVal('certificate_seal_logo_url', '/images/certificate-logo-gold.png'));
    $customSealBgUrl = trim((string) \App\Models\Setting::getVal('certificate_seal_bg_url', '/images/certificate-gold-seal.png'));
    $trainerSigUrl = trim((string) \App\Models\Setting::getVal('certificate_trainer_signature_url', '/images/cert-official/sig-trainer.svg'));
    $governingSigUrl = trim((string) \App\Models\Setting::getVal('certificate_governing_signature_url', '/images/cert-official/sig-governing.svg'));
    $trainerSigSrc = $trainerSigUrl !== '' ? (str_starts_with($trainerSigUrl, 'http') ? $trainerSigUrl : asset(ltrim($trainerSigUrl, '/'))) : asset('images/cert-official/sig-trainer.svg');
    $governingSigSrc = $governingSigUrl !== '' ? (str_starts_with($governingSigUrl, 'http') ? $governingSigUrl : asset(ltrim($governingSigUrl, '/'))) : asset('images/cert-official/sig-governing.svg');
    $signatureMode = ($isAdminPreview ? request('signature_mode') : null) ?: (\App\Models\Setting::getVal('certificate_signature_mode', 'auto') ?: 'auto');
    $isAdminViewer = $isAdminPreview || (auth()->check() && ((method_exists(auth()->user(), 'isAdmin') && auth()->user()->isAdmin()) || (auth()->user()->role ?? null) === 'admin'));
    $rawDragOffsets = \App\Models\Setting::where('key', 'certificate_drag_offsets')->value('value') ?: '{}';
    $allDragOffsets = json_decode((string) $rawDragOffsets, true);
    $tplDragOffsets = is_array($allDragOffsets[$template] ?? null) ? $allDragOffsets[$template] : [];
    $dragStyle = function (string $key, string $extraTransform = '') use ($tplDragOffsets): string {
        $dx = (float) ($tplDragOffsets[$key]['x'] ?? 0);
        $dy = (float) ($tplDragOffsets[$key]['y'] ?? 0);
        $sc = (float) ($tplDragOffsets[$key]['s'] ?? 1);
        $parts = [];
        if ($extraTransform !== '') $parts[] = $extraTransform;
        if ($dx !== 0.0 || $dy !== 0.0) $parts[] = "translate({$dx}cqw, {$dy}cqw)";
        if (abs($sc - 1.0) >= 0.01) $parts[] = "scale({$sc})";
        return empty($parts) ? '' : 'transform: ' . implode(' ', $parts) . ';';
    };
    $dragAttrs = function (string $key) use ($tplDragOffsets): string {
        $dx = (float) ($tplDragOffsets[$key]['x'] ?? 0);
        $dy = (float) ($tplDragOffsets[$key]['y'] ?? 0);
        $sc = (float) ($tplDragOffsets[$key]['s'] ?? 1);
        return "data-drag-key=\"{$key}\" data-dx=\"{$dx}\" data-dy=\"{$dy}\" data-scale=\"{$sc}\"";
    };
    $idLabel = \App\Models\Setting::getVal('certificate_id_label', 'CERTIFICATE ID:');
    $dateLabel = \App\Models\Setting::getVal('certificate_date_label', 'DATE:');
    $batchLabel = \App\Models\Setting::getVal('certificate_batch_label', 'BATCH:');
    $instFontSize = (float) \App\Models\Setting::getVal('certificate_institution_font_size', '31') ?: 31;
    $titleFontSize = (float) (($isAdminPreview ? request('title_font_size') : null) ?: \App\Models\Setting::getVal('certificate_title_font_size', '35')) ?: 35;
    $recipientFontSize = (float) (($isAdminPreview ? request('recipient_font_size') : null) ?: \App\Models\Setting::getVal('certificate_recipient_font_size', '32')) ?: 32;
    $courseFontSize = (float) (($isAdminPreview ? request('course_font_size') : null) ?: \App\Models\Setting::getVal('certificate_course_font_size', '30')) ?: 30;
    $bodyFontSize = (float) (($isAdminPreview ? request('body_font_size') : null) ?: \App\Models\Setting::getVal('certificate_body_font_size', '16.5')) ?: 16.5;
    $metaFontSize = (float) (($isAdminPreview ? request('meta_font_size') : null) ?: \App\Models\Setting::getVal('certificate_meta_font_size', '11')) ?: 11;
    $sealFontSize = (float) (($isAdminPreview ? request('seal_font_size') : null) ?: \App\Models\Setting::getVal('certificate_seal_font_size', '15')) ?: 15;
    $certSubtitle = ($isAdminPreview ? request('subtitle') : null) ?: (\App\Models\Setting::getVal('certificate_subtitle', 'OF PARTICIPATION') ?: 'OF PARTICIPATION');
    $sidebarColor = ($isAdminPreview ? request('sidebar_color') : null) ?: (\App\Models\Setting::getVal('certificate_sidebar_color', '#07398d') ?: '#07398d');
    $accentColor = ($isAdminPreview ? request('accent_color') : null) ?: (\App\Models\Setting::getVal('certificate_accent_color', '#AF804F') ?: '#AF804F');
    $recipientColor = ($isAdminPreview ? request('recipient_color') : null) ?: (\App\Models\Setting::getVal('certificate_recipient_color', '#410200') ?: '#410200');
    $titleColorHex = ($isAdminPreview ? request('title_color') : null) ?: (\App\Models\Setting::getVal('certificate_title_color', '#1c2a4c') ?: '#1c2a4c');
    $bodyColorHex = ($isAdminPreview ? request('body_color') : null) ?: (\App\Models\Setting::getVal('certificate_body_color', '#1c2a4c') ?: '#1c2a4c');
    $courseColorHex = ($isAdminPreview ? request('course_color') : null) ?: (\App\Models\Setting::getVal('certificate_course_color', '#003878') ?: '#003878');
    $metaColorHex = ($isAdminPreview ? request('meta_color') : null) ?: (\App\Models\Setting::getVal('certificate_meta_color', '#23bf70') ?: '#23bf70');
    $titleFont = ($isAdminPreview ? request('title_font') : null) ?: (\App\Models\Setting::getVal('certificate_title_font', 'Cinzel') ?: 'Cinzel');
    $recipientFont = ($isAdminPreview ? request('recipient_font') : null) ?: (\App\Models\Setting::getVal('certificate_recipient_font', 'Alex Brush') ?: 'Alex Brush');
    $courseFont = ($isAdminPreview ? request('course_font') : null) ?: (\App\Models\Setting::getVal('certificate_course_font', 'Anton') ?: 'Anton');
    $bodyFont = ($isAdminPreview ? request('body_font') : null) ?: (\App\Models\Setting::getVal('certificate_body_font', 'Aleo') ?: 'Aleo');
    $logoTopPct = (float) (($isAdminPreview && request()->filled('logo_top') ? request('logo_top') : null) ?? \App\Models\Setting::getVal('certificate_logo_top', '1.5'));
    $logoWidthPct = (float) (($isAdminPreview && request()->filled('logo_width') ? request('logo_width') : null) ?? \App\Models\Setting::getVal('certificate_logo_width', '34.5')) ?: 34.5;
    $titleTopPct = (float) (($isAdminPreview && request()->filled('title_top') ? request('title_top') : null) ?? \App\Models\Setting::getVal('certificate_title_top', '18.6'));
    $confermentTopPct = (float) (($isAdminPreview && request()->filled('conferment_top') ? request('conferment_top') : null) ?? \App\Models\Setting::getVal('certificate_conferment_top', '29.8'));
    $recipientTopPct = (float) (($isAdminPreview && request()->filled('recipient_top') ? request('recipient_top') : null) ?? \App\Models\Setting::getVal('certificate_recipient_top', '34.8'));
    $bodyTopPct = (float) (($isAdminPreview && request()->filled('body_top') ? request('body_top') : null) ?? \App\Models\Setting::getVal('certificate_body_top', '45.4'));
    $courseTopPct = (float) (($isAdminPreview && request()->filled('course_top') ? request('course_top') : null) ?? \App\Models\Setting::getVal('certificate_course_top', '54.0'));
    $metaTopPct = (float) (($isAdminPreview && request()->filled('meta_top') ? request('meta_top') : null) ?? \App\Models\Setting::getVal('certificate_meta_top', '67.2'));
    $metaLeftPct = (float) (($isAdminPreview && request()->filled('meta_left') ? request('meta_left') : null) ?? \App\Models\Setting::getVal('certificate_meta_left', '5.2'));
    $qrTopPct = (float) (($isAdminPreview && request()->filled('qr_top') ? request('qr_top') : null) ?? \App\Models\Setting::getVal('certificate_qr_top', '62.0'));
    $qrWidthPct = (float) (($isAdminPreview && request()->filled('qr_width') ? request('qr_width') : null) ?? \App\Models\Setting::getVal('certificate_qr_width', '19.8')) ?: 19.8;
    $footerBottomPct = (float) (($isAdminPreview && request()->filled('footer_bottom') ? request('footer_bottom') : null) ?? \App\Models\Setting::getVal('certificate_footer_bottom', '6.2'));
    $sealSizeCqw = (float) (($isAdminPreview && request()->filled('seal_size') ? request('seal_size') : null) ?? \App\Models\Setting::getVal('certificate_seal_size', '14.8')) ?: 14.8;
    $titleFontCss = "'{$titleFont}', 'Cinzel', serif";
    $recipientFontCss = "'{$recipientFont}', 'Alex Brush', cursive";
    $courseFontCss = "'{$courseFont}', 'Anton', sans-serif";
    $bodyFontCss = "'{$bodyFont}', 'Aleo', serif";
    $courseTitleLen = mb_strlen((string) $course->title);
    $courseFontSizeAdjusted = $courseTitleLen > 52 ? round($courseFontSize * 0.8, 1) : $courseFontSize;
    $verifyUrl = route('certificate.verify', $certificate->certificate_number);
    $qrSeed = crc32((string) $certificate->certificate_number);

    // Theme Palettes (Preserving all 4 previous templates + new default 'acs_signature')
    $themes = [
        'acs_signature' => [
            'name' => 'ACS Official Signature',
            'outer_border' => 'border-[#b91c1c]',
            'outer_border_hex' => '#b91c1c',
            'inner_border' => 'border-[#d4af37]',
            'bg_gradient' => 'from-[#fcf8f6] via-[#fdfafa] to-[#faf4f2]',
            'inst_color' => 'text-[#5b1415]',
            'tagline_color' => 'text-[#991b1b]',
            'badge_color' => 'text-[#b89758]',
            'badge_icon' => 'fa-award',
            'title_color' => 'text-[#641617]',
            'recipient_color' => 'text-[#b5892e]',
            'recipient_border' => 'border-[#64748b]',
            'course_color' => 'text-[#cc292b]',
            'divider' => 'border-[#e2d5bd]',
            'seal_bg' => 'from-[#dfba73] via-[#fae3a6] to-[#b89758]',
            'seal_border' => 'border-[#b89758]',
            'seal_inner_border' => 'border-[#8d6a2a]',
            'seal_text_color' => 'text-[#5c4010]',
            'seal_icon' => 'fa-stamp',
            'sig_color' => 'text-[#111827]',
        ],
        'classic_navy' => [
            'name' => 'Royal Navy & Gold',
            'outer_border' => 'border-[#051c45]',
            'outer_border_hex' => '#051c45',
            'inner_border' => 'border-[#b89758]',
            'bg_gradient' => 'from-[#fffefc] via-white to-[#faf6ef]',
            'inst_color' => 'text-[#051c45]',
            'tagline_color' => 'text-[#c30102]',
            'badge_color' => 'text-[#b89758]',
            'badge_icon' => 'fa-award',
            'title_color' => 'text-[#b89758]',
            'recipient_color' => 'text-[#051c45]',
            'recipient_border' => 'border-[#b89758]',
            'course_color' => 'text-[#c30102]',
            'divider' => 'border-[#e2d5bd]',
            'seal_bg' => 'from-[#dfba73] via-[#fae3a6] to-[#b89758]',
            'seal_border' => 'border-[#b89758]',
            'seal_inner_border' => 'border-[#8d6a2a]',
            'seal_text_color' => 'text-[#5c4010]',
            'seal_icon' => 'fa-stamp',
            'sig_color' => 'text-[#051c45]',
        ],
        'modern_emerald' => [
            'name' => 'Modern Luxury Emerald',
            'outer_border' => 'border-[#064e3b]',
            'outer_border_hex' => '#064e3b',
            'inner_border' => 'border-[#10b981]',
            'bg_gradient' => 'from-[#f0fdf4] via-white to-[#f7fee7]/40',
            'inst_color' => 'text-[#064e3b]',
            'tagline_color' => 'text-[#059669]',
            'badge_color' => 'text-[#10b981]',
            'badge_icon' => 'fa-shield-halved',
            'title_color' => 'text-[#047857]',
            'recipient_color' => 'text-[#064e3b]',
            'recipient_border' => 'border-[#10b981]',
            'course_color' => 'text-[#059669]',
            'divider' => 'border-[#a7f3d0]',
            'seal_bg' => 'from-[#10b981] via-[#6ee7b7] to-[#047857]',
            'seal_border' => 'border-[#10b981]',
            'seal_inner_border' => 'border-[#064e3b]',
            'seal_text_color' => 'text-[#064e3b]',
            'seal_icon' => 'fa-certificate',
            'sig_color' => 'text-[#064e3b]',
        ],
        'crimson_prestige' => [
            'name' => 'Crimson Prestige',
            'outer_border' => 'border-[#880102]',
            'outer_border_hex' => '#880102',
            'inner_border' => 'border-[#051c45]',
            'bg_gradient' => 'from-[#fff1f2]/40 via-white to-[#fff5f5]',
            'inst_color' => 'text-[#880102]',
            'tagline_color' => 'text-[#051c45]',
            'badge_color' => 'text-[#880102]',
            'badge_icon' => 'fa-star',
            'title_color' => 'text-[#880102]',
            'recipient_color' => 'text-[#051c45]',
            'recipient_border' => 'border-[#880102]',
            'course_color' => 'text-[#880102]',
            'divider' => 'border-[#fecdd3]',
            'seal_bg' => 'from-[#e11d48] via-[#fda4af] to-[#9f1239]',
            'seal_border' => 'border-[#be123c]',
            'seal_inner_border' => 'border-[#880102]',
            'seal_text_color' => 'text-[#880102]',
            'seal_icon' => 'fa-award',
            'sig_color' => 'text-[#880102]',
        ],
        'minimalist_corporate' => [
            'name' => 'Minimalist Corporate',
            'outer_border' => 'border-slate-900',
            'outer_border_hex' => '#0f172a',
            'inner_border' => 'border-slate-300',
            'bg_gradient' => 'from-slate-50 via-white to-slate-50',
            'inst_color' => 'text-slate-900',
            'tagline_color' => 'text-slate-600',
            'badge_color' => 'text-slate-400',
            'badge_icon' => 'fa-circle-check',
            'title_color' => 'text-slate-700',
            'recipient_color' => 'text-slate-900',
            'recipient_border' => 'border-slate-400',
            'course_color' => 'text-slate-800',
            'divider' => 'border-slate-200',
            'seal_bg' => 'from-slate-300 via-slate-100 to-slate-400',
            'seal_border' => 'border-slate-400',
            'seal_inner_border' => 'border-slate-500',
            'seal_text_color' => 'text-slate-800',
            'seal_icon' => 'fa-check',
            'sig_color' => 'text-slate-900',
        ],
    ];

    $theme = $themes[$template] ?? $themes['acs_signature'];
    $defaultGoldLogo = file_exists(public_path('images/logo.png'))
        ? asset('images/logo.png')
        : (\App\Models\Setting::getVal('site_logo') ?: asset('images/certificate-logo-gold.png'));
    $certGoldLogo = !empty($customLogoUrl)
        ? (str_starts_with($customLogoUrl, 'http') ? $customLogoUrl : asset(ltrim($customLogoUrl, '/')))
        : $defaultGoldLogo;
    $certSealLogo = !empty($customSealLogoUrl)
        ? (str_starts_with($customSealLogoUrl, 'http') ? $customSealLogoUrl : asset(ltrim($customSealLogoUrl, '/')))
        : $certGoldLogo;
    $defaultGoldSeal = file_exists(public_path('images/certificate-gold-seal.png'))
        ? asset('images/certificate-gold-seal.png')
        : null;
    $certGoldSeal = !empty($customSealBgUrl)
        ? (str_starts_with($customSealBgUrl, 'http') ? $customSealBgUrl : asset(ltrim($customSealBgUrl, '/')))
        : $defaultGoldSeal;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet">
    <title>{{ $certTitle }} - {{ $course->title }} - {{ $institutionName }}</title>
    <link rel="icon" href="{{ \App\Models\Setting::getVal('site_logo') ?: asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Aleo:wght@400;700&family=Alex+Brush&family=Allura&family=Anton&family=Archivo+Black&family=Bebas+Neue&family=Cinzel:wght@500;600;700;800;900&family=Cinzel+Decorative:wght@700;900&family=Cormorant+Garamond:wght@500;600;700&family=Dancing+Script:wght@600;700&family=EB+Garamond:wght@500;600;700&family=Great+Vibes&family=Libre+Baskerville:wght@700&family=Lora:wght@400;700&family=Merriweather:wght@400;700&family=Montserrat:wght@400;500;600;700;800;900&family=Open+Sans:wght@400;600;700&family=Oswald:wght@600;700&family=Parisienne&family=Pinyon+Script&family=Playfair+Display:ital,wght@0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@700;800&family=Poppins:wght@500;600;700;800&family=Roboto:wght@700&family=Sacramento&family=Tangerine:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {!! acs_inline_compiled_css() !!}

    <style>
        .font-cinzel { font-family: 'Cinzel', serif; }
        .font-cormorant { font-family: 'Cormorant Garamond', 'Cinzel', serif; }
        .font-playfair { font-family: 'Playfair Display', serif; }
        .font-script { font-family: 'Great Vibes', cursive; }
        .font-sans-body { font-family: 'Montserrat', sans-serif; }
        .font-display-heavy { font-family: 'Montserrat', sans-serif; font-weight: 900; }
        .font-aleo { font-family: 'Aleo', serif; }
        .font-anton { font-family: 'Anton', sans-serif; }
        .font-amoresa { font-family: 'Alex Brush', 'Great Vibes', cursive; }
        .font-canva-sans { font-family: 'Plus Jakarta Sans', 'Montserrat', sans-serif; }
        .font-roboto-bold { font-family: 'Roboto', sans-serif; font-weight: 700; }

        .acs-portrait-cert {
            container-type: inline-size;
        }
        .acs-edit-mode [data-drag-key] {
            outline: 1.5px dashed rgba(245, 158, 11, 0.85);
            outline-offset: 2px;
            cursor: move !important;
            touch-action: none;
            user-select: none;
            transition: outline-color 0.15s ease;
        }
        .acs-edit-mode [data-drag-key]:hover,
        .acs-edit-mode [data-drag-key].acs-drag-selected {
            outline: 1.5px solid #2563eb;
            background-color: rgba(37, 99, 235, 0.05);
            position: relative;
        }
        .acs-resize-handle {
            position: absolute;
            width: 10px;
            height: 10px;
            background: #ffffff;
            border: 2px solid #2563eb;
            border-radius: 9999px;
            z-index: 60;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
        }
        .acs-resize-handle[data-corner="nw"] { top: -5px; left: -5px; cursor: nwse-resize; }
        .acs-resize-handle[data-corner="ne"] { top: -5px; right: -5px; cursor: nesw-resize; }
        .acs-resize-handle[data-corner="sw"] { bottom: -5px; left: -5px; cursor: nesw-resize; }
        .acs-resize-handle[data-corner="se"] { bottom: -5px; right: -5px; cursor: nwse-resize; }
        .acs-snap-guide-v {
            position: absolute;
            top: 0;
            bottom: 0;
            left: 50%;
            width: 1px;
            border-left: 1.5px dashed #ec4899;
            pointer-events: none;
            z-index: 55;
            display: none;
        }
        @media print {
            .acs-resize-handle, .acs-snap-guide-v { display: none !important; }
        }

        @page {
            size: {{ $template === 'acs_signature' ? 'A4 portrait' : 'A4 landscape' }};
            margin: 0;
        }

        @media print {
            html, body {
                display: block !important;
                width: 100% !important;
                height: 100% !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
                overflow: hidden !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print {
                display: none !important;
            }
            @if($template === 'acs_signature')
            .acs-portrait-cert {
                position: fixed !important;
                inset: 0 !important;
                top: 0 !important;
                left: 0 !important;
                right: 0 !important;
                bottom: 0 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                width: 100vw !important;
                height: 100vh !important;
                max-width: none !important;
                max-height: none !important;
                aspect-ratio: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                page-break-inside: avoid !important;
                page-break-before: avoid !important;
                page-break-after: avoid !important;
                break-inside: avoid !important;
                overflow: hidden !important;
            }
            @else
            .certificate-wrapper {
                position: fixed !important;
                inset: 0 !important;
                top: 0 !important;
                left: 0 !important;
                right: 0 !important;
                bottom: 0 !important;
                box-shadow: none !important;
                border: 1.1cqw solid {{ $accentColor }} !important;
                border-radius: 0 !important;
                width: 100vw !important;
                height: 100vh !important;
                max-height: none !important;
                max-width: none !important;
                aspect-ratio: auto !important;
                margin: 0 !important;
                padding: 2.4cqw !important;
                box-sizing: border-box !important;
                page-break-inside: avoid !important;
                page-break-before: avoid !important;
                page-break-after: avoid !important;
                break-inside: avoid !important;
                overflow: hidden !important;
                container-type: inline-size !important;
            }
            @endif
            .certificate-inner {
                height: 100% !important;
                max-height: 100% !important;
                padding: {{ $template === 'acs_signature' ? '4mm 11mm' : '2.4cqw 3.0cqw' }} !important;
                box-sizing: border-box !important;
                display: flex !important;
                flex-direction: column !important;
                justify-content: space-between !important;
                overflow: hidden !important;
            }
            .acs-sig-logo {
                width: 152px !important;
                height: 141px !important;
            }
            .acs-sig-watermark {
                width: 410px !important;
                height: 410px !important;
            }
            .acs-print-inst {
                font-size: {{ round($instFontSize * 1.08, 1) }}px !important;
                line-height: 1.15 !important;
            }
            .acs-print-tagline {
                font-size: 12px !important;
            }
            .acs-print-title {
                font-size: {{ round($titleFontSize * 1.08, 1) }}px !important;
                line-height: 1.05 !important;
            }
            .acs-print-confer {
                font-size: 18px !important;
            }
            .acs-print-recipient {
                font-size: {{ round($recipientFontSize * 1.08, 1) }}px !important;
                line-height: 1.15 !important;
            }
            .acs-print-body {
                font-size: {{ round($bodyFontSize * 1.08, 1) }}px !important;
                line-height: 1.35 !important;
            }
            .acs-print-course {
                font-size: {{ round($courseFontSizeAdjusted * 1.08, 1) }}px !important;
                line-height: 1.18 !important;
            }
            .acs-sig-qr {
                width: 76px !important;
                height: 76px !important;
            }
            .acs-sig-seal {
                width: 112px !important;
                height: 112px !important;
            }
            .acs-sig-script {
                font-size: 30px !important;
            }
            .acs-sig-label {
                font-size: 12px !important;
            }
            .acs-sig-id {
                font-size: 12.5px !important;
            }
        }
    </style>
</head>
<body class="bg-slate-900 text-slate-800 font-sans-body min-h-screen flex flex-col items-center justify-start p-3 sm:p-6 lg:p-8">

    <!-- Top Action Toolbar (Hidden during print) -->
    <div class="no-print w-full max-w-5xl mb-4 sm:mb-6 flex flex-wrap items-center justify-between gap-3 bg-slate-800/90 backdrop-blur-md p-3 sm:p-4 rounded-2xl border border-slate-700 text-white shadow-xl">
        <div class="flex items-center gap-3">
            @if(auth()->check() && auth()->user()->isAdmin())
                <a href="{{ route('admin.certificates.index') }}" class="p-2 px-3 rounded-xl bg-slate-700 hover:bg-slate-600 transition-colors text-xs font-semibold flex items-center gap-1.5 text-amber-300">
                    <i class="fas fa-sliders-h"></i> Certificate Customizer
                </a>
            @else
                <a href="{{ route('dashboard') }}" class="p-2 px-3 rounded-xl bg-slate-700 hover:bg-slate-600 transition-colors text-xs font-semibold flex items-center gap-1.5">
                    <i class="fas fa-arrow-left"></i> Dashboard
                </a>
            @endif
            <span class="text-xs text-slate-300 hidden md:inline">
                Credential: <strong class="text-emerald-400 font-mono">{{ $certificate->certificate_number }}</strong>
            </span>
        </div>

        <!-- Quick Template Switcher & Actions -->
        <div class="flex flex-wrap items-center gap-2 sm:gap-3">
            <!-- Template Pills (Responsive on Mobile & Desktop) -->
            <div class="flex items-center gap-1 bg-slate-900/80 p-1 rounded-xl border border-slate-700 text-[10px] overflow-x-auto max-w-full">
                <span class="hidden sm:inline text-slate-400 px-1 font-bold">Theme:</span>
                @foreach($themes as $themeKey => $tConfig)
                    <a 
                        href="?template={{ $themeKey }}{{ request('as_user') ? '&as_user=' . request('as_user') : '' }}" 
                        class="shrink-0 px-2 py-1 rounded-lg font-bold transition-all {{ $template === $themeKey ? 'bg-primary text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}"
                        title="{{ $tConfig['name'] }}"
                    >
                        {{ $themeKey === 'acs_signature' ? 'ACS Official' : explode(' ', $tConfig['name'])[0] }}
                    </a>
                @endforeach
            </div>

            @if($isAdminViewer)
                <button
                    type="button"
                    id="acsEditLayoutBtn"
                    class="px-3 py-2 bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-extrabold rounded-xl shadow-md transition-all flex items-center gap-1.5 cursor-pointer"
                    title="Drag, align, and resize any certificate element"
                >
                    <i class="fas fa-arrows-alt"></i> <span>Edit Layout</span>
                </button>
                <div id="acsSizeControls" class="hidden items-center gap-1 bg-slate-800 border border-slate-700 rounded-xl px-2 py-1 text-xs text-white">
                    <span id="acsSelectedLabel" class="text-[11px] font-bold text-amber-300 px-1">Select item</span>
                    <button type="button" id="acsScaleDown" class="px-2 py-0.5 bg-slate-700 hover:bg-slate-600 rounded font-bold cursor-pointer" title="Decrease element size">−</button>
                    <span id="acsScaleValue" class="text-[11px] font-mono px-1 min-w-[38px] text-center">100%</span>
                    <button type="button" id="acsScaleUp" class="px-2 py-0.5 bg-slate-700 hover:bg-slate-600 rounded font-bold cursor-pointer" title="Increase element size">+</button>
                    <button type="button" id="acsScaleReset" class="px-1.5 py-0.5 bg-slate-700 hover:bg-slate-600 rounded text-[10px] font-bold cursor-pointer" title="Reset element size to 100%">1:1</button>
                </div>
                <button
                    type="button"
                    id="acsSaveLayoutBtn"
                    class="hidden px-3 py-2 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-extrabold rounded-xl shadow-md transition-all flex items-center gap-1.5 cursor-pointer"
                >
                    <i class="fas fa-save"></i> <span>Save Layout</span>
                </button>
                <button
                    type="button"
                    id="acsResetLayoutBtn"
                    class="hidden px-3 py-2 bg-slate-700 hover:bg-slate-600 text-white text-xs font-bold rounded-xl shadow-md transition-all flex items-center gap-1.5 cursor-pointer"
                    title="Reset all dragged positions and sizes back to default"
                >
                    <i class="fas fa-undo"></i> <span>Reset Alignment</span>
                </button>
            @endif

            <button 
                onclick="window.print()" 
                class="px-4 py-2 bg-[#c30102] hover:bg-[#a50001] text-white text-xs font-bold rounded-xl shadow-md transition-all flex items-center gap-2 cursor-pointer"
            >
                <i class="fas fa-print"></i> Print / PDF
            </button>
            <a 
                href="{{ route('certificate.verify', $certificate->certificate_number) }}" 
                target="_blank"
                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-xl shadow-md transition-all flex items-center gap-2"
            >
                <i class="fas fa-check-circle"></i> Verify
            </a>
        </div>
    </div>

    @if($template === 'acs_signature')
        <!-- ========================================================================= -->
        <!-- DEFAULT TEMPLATE: EXACT 1:1 BLUE & GOLD MODERN ACS CERTIFICATE (A4 PORTRAIT) -->
        <!-- ========================================================================= -->
        <div class="acs-portrait-cert certificate-wrapper w-full bg-white shadow-2xl relative overflow-hidden select-none mx-auto"
             style="max-width: 794px; aspect-ratio: 595.28 / 841.89; container-type: inline-size;">

            <!-- Hidden SEO & Test Compatibility Anchor -->
            <span class="sr-only">ACS Academy • Learn, Grow, Lead. {{ $institutionName }} {{ $facultyEndorsement }}</span>

            <!-- Left Vertical Sidebar (Admin-Configurable Primary Color) -->
            <div class="absolute inset-y-0 left-0 z-0"
                 style="width: 13.6%; background: linear-gradient(180deg, {{ $sidebarColor }} 0%, #042868 55%, {{ $sidebarColor }} 100%);">
            </div>

            <!-- Metallic Gold / Accent Outer Frame -->
            <div class="absolute top-0 right-0 z-10 pointer-events-none"
                 style="left: 13.6%; height: 1.65%; background-color: {{ $accentColor }};"></div>
            <div class="absolute bottom-0 right-0 z-10 pointer-events-none"
                 style="left: 13.6%; height: 1.65%; background-color: {{ $accentColor }};"></div>
            <div class="absolute top-0 bottom-0 right-0 z-10 pointer-events-none"
                 style="width: 2.35%; background-color: {{ $accentColor }};"></div>
            <div class="absolute top-0 bottom-0 z-10 pointer-events-none"
                 style="left: 13.6%; width: 2.35%; background-color: {{ $accentColor }};"></div>

            <!-- Inner Content Area (Right of Blue+Gold Sidebar) -->
            <div class="absolute overflow-hidden flex flex-col"
                 style="top: 1.65%; bottom: 1.65%; left: 15.95%; right: 2.35%; background-color: #f9fafc;">

                <!-- Subtle Geometric Background Texture (Exact PDF bg-blue.jpg) -->
                <img src="{{ asset('images/cert-official/bg-blue.jpg') }}"
                     alt=""
                     class="pointer-events-none absolute inset-0 w-full h-full object-cover z-0"
                     style="opacity: 0.22;">

                <!-- Center Faint Circular ACS Watermark (Exact PDF acs-logo-circle.png) -->
                @if($showWatermark)
                    <div class="pointer-events-none absolute inset-0 flex items-center justify-center z-0" style="transform: translateY(6%);">
                        <img src="{{ asset('images/cert-official/acs-logo-circle.png') }}"
                             alt=""
                             class="h-auto object-contain"
                             style="width: 62%; opacity: 0.14;">
                    </div>
                @endif

                <!-- Foreground Certificate Content (Exact PDF Percentage Coordinates) -->
                <div class="relative z-10 w-full h-full">

                    <!-- 1. Top ACS Circular Crest Logo (Respects Custom Uploaded Logo) -->
                    @php
                        $topCrestLogo = $certGoldLogo;
                        $sigTitleCqw = round(7.5 * ($titleFontSize / 35), 2);
                        $sigBodyCqw = round(2.32 * ($bodyFontSize / 16.5), 2);
                        $sigMetaCqw = round(1.65 * ($metaFontSize / 11), 2);
                        $sigCourseBaseCqw = $courseTitleLen > 48 ? 3.35 : 4.35;
                        $sigCourseCqw = round($sigCourseBaseCqw * ($courseFontSize / 30), 2);
                        $recScale = $recipientFontSize / 32;
                    @endphp
                    <div class="absolute left-0 right-0 flex justify-center" {!! $dragAttrs('logo') !!} style="top: {{ $logoTopPct }}%; {{ $dragStyle('logo') }}">
                        <img src="{{ $topCrestLogo }}"
                             alt="{{ $institutionName }}"
                             class="object-contain border-0 bg-transparent"
                             style="width: {{ $logoWidthPct }}%; max-height: 18cqw; height: auto;">
                    </div>

                    <!-- 2. CERTIFICATE / SUBTITLE -->
                    <div class="absolute left-0 right-0 text-center px-[4%]" style="top: {{ $titleTopPct }}%;">
                        <h1 class="font-bold uppercase m-0" {!! $dragAttrs('title') !!}
                            style="font-family: {!! $titleFontCss !!}; color: {{ $titleColorHex }}; font-size: {{ $sigTitleCqw }}cqw; line-height: 1.02; letter-spacing: 0.02em; {{ $dragStyle('title') }}">
                            {{ $certTitle }}
                        </h1>
                        @if(!empty($certSubtitle))
                            <p class="font-canva-sans font-bold uppercase m-0" {!! $dragAttrs('subtitle') !!}
                               style="color: {{ $titleColorHex }}; font-size: 2.8cqw; line-height: 1.2; letter-spacing: 0.04em; margin-top: 0.6%; {{ $dragStyle('subtitle') }}">
                                {{ $certSubtitle }}
                            </p>
                        @endif
                    </div>

                    <!-- 3. Conferment Text -->
                    <div class="absolute left-0 right-0 text-center px-[4%]" {!! $dragAttrs('conferment') !!} style="top: {{ $confermentTopPct }}%; {{ $dragStyle('conferment') }}">
                        <p class="font-bold m-0"
                           style="font-family: {!! $bodyFontCss !!}; color: {{ $bodyColorHex }}; font-size: 3.1cqw; line-height: 1.2;">
                            {{ $confermentText }}
                        </p>
                    </div>

                    <!-- 4. Recipient Name (Admin-Configurable Font, Size & Accent Color + Auto-Fit) -->
                    @php
                        $recipientNameStr = trim((string) $user->name);
                        $recipientLen = mb_strlen($recipientNameStr);
                        $baseRecCqw = match (true) {
                            $recipientLen > 30 => 3.7,
                            $recipientLen > 24 => 4.5,
                            $recipientLen > 18 => 5.4,
                            default => 6.8,
                        };
                        $recipientCqw = round($baseRecCqw * $recScale, 2) . 'cqw';
                    @endphp
                    <div class="absolute left-0 right-0 flex flex-col items-center text-center px-[6%]" {!! $dragAttrs('recipient') !!} style="top: {{ $recipientTopPct }}%; {{ $dragStyle('recipient') }}">
                        <div class="acs-cert-recipient-name whitespace-nowrap inline-block max-w-full"
                             data-base-cqw="{{ $recipientCqw }}"
                             style="font-family: {!! $recipientFontCss !!}; color: {{ $recipientColor }}; font-size: {{ $recipientCqw }}; line-height: 1.12;">
                            {{ $user->name }}
                        </div>
                        <div style="width: 86%; height: 0.22cqw; background-color: {{ $accentColor }}; margin-top: 0.9%;"></div>
                    </div>

                    <!-- 5. Participation Body Text -->
                    <div class="absolute left-0 right-0 flex justify-center text-center" {!! $dragAttrs('body') !!} style="top: {{ $bodyTopPct }}%; {{ $dragStyle('body') }}">
                        <p class="font-normal m-0"
                           style="font-family: {!! $bodyFontCss !!}; color: {{ $bodyColorHex }}; font-size: {{ $sigBodyCqw }}cqw; line-height: 1.42; max-width: 86%;">
                            {{ $completionText }}
                        </p>
                    </div>

                    <!-- 6. Course Title (Admin-Configurable Font, Size & Color) -->
                    <div class="absolute left-0 right-0 text-center" {!! $dragAttrs('course') !!} style="top: {{ $courseTopPct }}%; padding: 0 3.5%; {{ $dragStyle('course') }}">
                        <h2 class="font-normal uppercase m-0"
                            style="font-family: {!! $courseFontCss !!}; color: {{ $courseColorHex }}; font-size: {{ $sigCourseCqw }}cqw; line-height: 1.16; letter-spacing: 0.015em;">
                            &ldquo;{{ mb_strtoupper($course->title) }}&rdquo;
                        </h2>
                    </div>

                    <!-- 7. Certificate ID & Date (Admin-Configurable Meta Color & Labels) -->
                    <div class="absolute text-left font-roboto-bold" {!! $dragAttrs('meta') !!}
                         style="top: {{ $metaTopPct }}%; left: {{ $metaLeftPct }}%; right: 4%; color: {{ $metaColorHex }}; font-size: {{ $sigMetaCqw }}cqw; line-height: 1.38; {{ $dragStyle('meta') }}">
                        @if(!empty($course->batch) && $course->show_batch)
                            <div class="uppercase">{{ $batchLabel }} {{ $course->batch }}</div>
                        @endif
                        <div class="uppercase">{{ $idLabel }} {{ $certificate->certificate_number }}</div>
                        <div class="uppercase">{{ $dateLabel }} {{ $certificate->issue_date ? \Carbon\Carbon::parse($certificate->issue_date)->format('d M Y') : '' }}</div>
                    </div>

                    <!-- 8. Bottom 3-Column Footer: Secondary Signatory | Gold Seal | Primary Signatory -->
                    <div class="absolute left-0 right-0"
                         style="bottom: {{ $footerBottomPct }}%; padding: 0 3.2%; display: grid; grid-template-columns: {{ $showSecondary ? '38% 20% 42%' : '35% 65%' }}; align-items: end;">

                        @if($showSecondary)
                        <!-- Left Column: Secondary Signatory -->
                        <div {!! $dragAttrs('sig_secondary') !!} style="display: flex; flex-direction: column; align-items: center; text-align: center; padding-bottom: 1.5cqw; {{ $dragStyle('sig_secondary') }}">
                            <div style="height: 10.5cqw; width: 100%; display: flex; align-items: flex-end; justify-content: center; margin-bottom: 0.8cqw; overflow: hidden;">
                                @if($signatureMode === 'upload')
                                    <img src="{{ $trainerSigSrc }}"
                                         alt="{{ $secondarySignatoryTitle }}"
                                         style="max-width: 78%; max-height: 10.2cqw; width: auto; height: auto; object-fit: contain;">
                                @else
                                    <span class="acs-cert-sig-name whitespace-nowrap inline-block max-w-full"
                                          style="font-family: 'Great Vibes', 'Alex Brush', cursive; color: #1c2a4c; font-size: 6.0cqw; line-height: 1.05; padding: 0 0.4cqw;">
                                        {{ $secondarySignatoryName }}
                                    </span>
                                @endif
                            </div>
                            <div style="width: 84%; height: 0.22cqw; background-color: {{ $accentColor }};"></div>
                            <span class="font-normal uppercase"
                                  style="font-family: {!! $bodyFontCss !!}; color: {{ $accentColor }}; font-size: 2.02cqw; letter-spacing: 0.02em; margin-top: 0.9cqw; line-height: 1.2;">
                                {{ $secondarySignatoryTitle }}
                            </span>
                            <span class="font-bold whitespace-nowrap truncate max-w-full"
                                  style="font-family: {!! $bodyFontCss !!}; color: #1c2a4c; font-size: 1.45cqw; line-height: 1.2; margin-top: 0.35cqw;">
                                {{ $institutionName }}
                            </span>
                        </div>
                        @endif

                        <!-- Center Column: Exact Gold Seal with Red Ribbon + Seal Logo & Curved Text -->
                        <div style="display: flex; align-items: flex-end; justify-content: center;">
                            @if($showSeal)
                                <div {!! $dragAttrs('seal') !!} style="position: relative; width: {{ $sealSizeCqw }}cqw; margin: 0 auto; {{ $dragStyle('seal') }}">
                                    <img src="{{ asset('images/cert-official/gold-seal.png') }}"
                                         alt="Official ACS Seal"
                                         style="width: 100%; height: auto; object-fit: contain; display: block;">
                                    @if($showSealText)
                                        <svg viewBox="0 0 200 200"
                                             style="position: absolute; left: 50%; top: 37.5%; transform: translate(-50%, -50%); width: 82%; height: auto; pointer-events: none;">
                                            <defs>
                                                <path id="acsSigSealTop" d="M 38,100 A 62,62 0 1,1 162,100" />
                                                <path id="acsSigSealBot" d="M 30,100 A 70,70 0 0,0 170,100" />
                                            </defs>
                                            <text fill="#5c3d0e" font-size="{{ $sealFontSize }}" font-weight="800" letter-spacing="1.6" font-family="Cinzel, serif">
                                                <textPath href="#acsSigSealTop" startOffset="50%" text-anchor="middle">{{ strtoupper($sealLine1) }}</textPath>
                                            </text>
                                            <text fill="#5c3d0e" font-size="{{ max(7, round($sealFontSize * 0.88, 1)) }}" font-weight="800" letter-spacing="1.8" font-family="Cinzel, serif">
                                                <textPath href="#acsSigSealBot" startOffset="50%" text-anchor="middle">{{ strtoupper($sealLine2) }}</textPath>
                                            </text>
                                        </svg>
                                    @endif
                                    @if($showSealLogo)
                                        <img src="{{ $certSealLogo }}"
                                             alt="Seal Logo"
                                             onerror="this.onerror=null;this.src='{{ $defaultGoldLogo }}';"
                                             style="position: absolute; left: 50%; top: 37.5%; transform: translate(-50%, -50%); width: 42%; height: 42%; max-height: 6.2cqw; object-fit: contain; border-radius: 9999px; pointer-events: none;">
                                    @endif
                                </div>
                            @endif
                        </div>

                        <!-- Right Column: Primary Governing Signatory -->
                        <div {!! $dragAttrs('sig_primary') !!} style="display: flex; flex-direction: column; align-items: center; text-align: center; padding-bottom: 1.5cqw; {{ $dragStyle('sig_primary') }}">
                            <div style="height: 10.5cqw; width: 100%; display: flex; align-items: flex-end; justify-content: center; margin-bottom: 0.8cqw; overflow: hidden;">
                                @if($signatureMode === 'upload')
                                    <img src="{{ $governingSigSrc }}"
                                         alt="{{ $primarySignatoryTitle }}"
                                         style="max-width: 78%; max-height: 10.5cqw; width: auto; height: auto; object-fit: contain;">
                                @else
                                    <span class="acs-cert-sig-name whitespace-nowrap inline-block max-w-full"
                                          style="font-family: 'Great Vibes', 'Alex Brush', cursive; color: #1c2a4c; font-size: 6.0cqw; line-height: 1.05; padding: 0 0.4cqw;">
                                        {{ $primarySignatoryName }}
                                    </span>
                                @endif
                            </div>
                            <div style="width: 88%; height: 0.22cqw; background-color: {{ $accentColor }};"></div>
                            <span class="font-normal uppercase"
                                  style="font-family: {!! $bodyFontCss !!}; color: {{ $accentColor }}; font-size: 2.00cqw; letter-spacing: 0.02em; margin-top: 0.9cqw; line-height: 1.2;">
                                {{ $primarySignatoryTitle }}
                            </span>
                            <span class="font-bold whitespace-nowrap truncate max-w-full"
                                  style="font-family: {!! $bodyFontCss !!}; color: #1c2a4c; font-size: 1.45cqw; line-height: 1.2; margin-top: 0.35cqw;">
                                {{ $institutionName }}
                            </span>
                        </div>

                    </div>
                </div>
            </div>

            <!-- Left Edge White QR Code Box (Overlapping Blue Sidebar + Gold Border, Exact PDF Position) -->
            @if($showQrCode)
                <a href="{{ $verifyUrl }}" target="_blank" title="Verify Certificate Authenticity"
                   {!! $dragAttrs('qr') !!}
                   class="absolute left-0 bg-white z-20 flex items-center justify-center"
                   style="top: {{ $qrTopPct }}%; width: {{ $qrWidthPct }}%; aspect-ratio: 1 / 1; padding: 0.45%; {{ $dragStyle('qr') }}">
                    {!! \App\Support\QrCodeGenerator::svg($verifyUrl, '#000000', '#ffffff', 0) !!}
                </a>
            @endif
        </div>
    @else
        <!-- ========================================================================= -->
        <!-- PREVIOUS 4 TEMPLATES PRESERVED (classic_navy, modern_emerald, etc.)       -->
        <!-- ========================================================================= -->
        <div class="certificate-wrapper w-full bg-[#fffdf9] shadow-2xl {{ $theme['outer_border'] }} relative overflow-hidden mx-auto"
             style="max-width: 1024px; aspect-ratio: 297 / 210; container-type: inline-size; border-style: solid; border-width: 1.15cqw; border-color: {{ $accentColor }}; border-radius: 2.2cqw; padding: 2.8cqw;">
            
            <!-- Ornate Inner Guilloche Border -->
            <div class="certificate-inner border-2 {{ $theme['inner_border'] }} relative overflow-hidden bg-gradient-to-b {{ $theme['bg_gradient'] }}"
                 style="height: 100%; padding: 2.2cqw 2.8cqw; border-radius: 1.2cqw; display: flex; flex-direction: column; justify-content: space-between;">
                <!-- ACS Official Geometric Background Texture -->
                <img src="{{ asset('images/cert-official/bg-blue.jpg') }}"
                     alt=""
                     class="pointer-events-none absolute inset-0 w-full h-full object-cover z-0"
                     style="opacity: 0.22;">

                <!-- Center Faint Circular ACS Watermark -->
                @if($showWatermark)
                    <div class="pointer-events-none absolute inset-0 flex items-center justify-center z-0">
                        <img src="{{ asset('images/cert-official/acs-logo-circle.png') }}"
                             alt=""
                             class="h-auto object-contain"
                             style="width: 44%; opacity: 0.12;">
                    </div>
                @endif

                <!-- Corner Decorative Badges (Equal 0.9cqw Gap from Inner Border) -->
                <div class="absolute {{ $theme['badge_color'] }} opacity-65 z-10 pointer-events-none" style="top: 0.9cqw; left: 0.9cqw; font-size: 1.35cqw; line-height: 1;"><i class="fas {{ $theme['badge_icon'] }}"></i></div>
                <div class="absolute {{ $theme['badge_color'] }} opacity-65 z-10 pointer-events-none" style="top: 0.9cqw; right: 0.9cqw; font-size: 1.35cqw; line-height: 1;"><i class="fas {{ $theme['badge_icon'] }}"></i></div>
                <div class="absolute {{ $theme['badge_color'] }} opacity-65 z-10 pointer-events-none" style="bottom: 0.9cqw; left: 0.9cqw; font-size: 1.35cqw; line-height: 1;"><i class="fas {{ $theme['badge_icon'] }}"></i></div>
                <div class="absolute {{ $theme['badge_color'] }} opacity-65 z-10 pointer-events-none" style="bottom: 0.9cqw; right: 0.9cqw; font-size: 1.35cqw; line-height: 1;"><i class="fas {{ $theme['badge_icon'] }}"></i></div>

                <div class="relative z-10 flex flex-col justify-between" style="height: 100%;">

                <!-- Header: Institute Crest & Logo -->
                <div class="text-center print-header" style="margin-bottom: 0.6cqw;">
                    <div class="inline-flex items-center justify-center" {!! $dragAttrs('logo') !!} style="margin-bottom: 0.5cqw; {{ $dragStyle('logo') }}">
                        <img src="{{ $certGoldLogo }}" alt="{{ $institutionName }} Crest" class="object-contain border-0 bg-transparent" style="width: 12.2cqw; height: 10.5cqw;" onerror="this.onerror=null;this.src='{{ asset('images/logo.png') }}';">
                    </div>
                    <!-- Institution Name (Configurable) -->
                    <h1 class="font-cinzel font-black tracking-widest {{ $theme['inst_color'] }} uppercase m-0" {!! $dragAttrs('inst_name') !!} style="font-size: 3.1cqw; line-height: 1.12; {{ $dragStyle('inst_name') }}">
                        {{ $institutionName }}
                    </h1>
                    <span class="font-cinzel font-bold {{ $theme['tagline_color'] }} tracking-[0.25em] uppercase block" {!! $dragAttrs('tagline') !!} style="font-size: 1.1cqw; margin-top: 0.25cqw; {{ $dragStyle('tagline') }}">
                        {{ $tagline }}
                    </span>
                    <p class="text-gray-500 uppercase tracking-wider m-0" {!! $dragAttrs('campus') !!} style="font-size: 0.92cqw; margin-top: 0.15cqw; {{ $dragStyle('campus') }}">
                        {{ $campusAddress }}
                    </p>
                </div>

                <!-- Title of Honor & Recipient -->
                <div class="text-center print-honor-block" style="margin: 0.4cqw 0;">
                    <span class="{{ $theme['title_color'] }} uppercase tracking-[0.26em] block font-extrabold"
                          {!! $dragAttrs('title') !!}
                          style="font-family: {!! $titleFontCss !!}; font-size: 2.3cqw; margin-bottom: 0.2cqw; {{ $dragStyle('title') }}">
                        {{ $certTitle }}
                    </span>
                    <p class="text-gray-600 italic m-0" {!! $dragAttrs('conferment') !!} style="font-family: {!! $bodyFontCss !!}; font-size: 1.32cqw; {{ $dragStyle('conferment') }}">{{ $confermentText }}</p>
                    
                    <!-- Recipient Name -->
                    <div class="border-b-2 border-dotted {{ $theme['recipient_border'] }} inline-block w-full max-w-[82%] px-2" {!! $dragAttrs('recipient') !!} style="margin: 0.6cqw auto; padding: 0.35cqw 1cqw; {{ $dragStyle('recipient') }}">
                        <h2 class="acs-cert-recipient-name font-black {{ $theme['recipient_color'] }} tracking-tight whitespace-nowrap inline-block m-0"
                            data-base-cqw="4.4cqw"
                            style="font-family: {!! $recipientFontCss !!}; color: {{ $recipientColor }}; font-size: 4.4cqw; line-height: 1.1;">
                            {{ $user->name }}
                        </h2>
                    </div>

                    <p class="text-gray-700 mx-auto leading-relaxed m-0" {!! $dragAttrs('body') !!} style="font-family: {!! $bodyFontCss !!}; font-size: 1.38cqw; line-height: 1.42; max-width: 66cqw; margin-top: 0.4cqw; {{ $dragStyle('body') }}">
                        {{ $completionText }}
                    </p>

                    <!-- Course Title -->
                    <h3 class="font-bold {{ $theme['course_color'] }} uppercase tracking-wide m-0"
                        {!! $dragAttrs('course') !!}
                        style="font-family: {!! $courseFontCss !!}; font-size: 2.65cqw; line-height: 1.15; margin-top: 0.7cqw; {{ $dragStyle('course') }}">
                        {{ $course->title }}
                    </h3>

                    {{-- Batch only shown when explicitly enabled by admin --}}
                    @if(!empty($course->batch) && $course->show_batch)
                        <p class="font-cinzel font-bold {{ $theme['inst_color'] }} tracking-wider uppercase m-0" {!! $dragAttrs('batch') !!} style="font-size: 1.25cqw; margin-top: 0.45cqw; {{ $dragStyle('batch') }}">
                            Cohort Intake: {{ $course->batch }}
                        </p>
                    @endif

                    <p class="text-gray-500 m-0" {!! $dragAttrs('endorsement') !!} style="font-size: 1.18cqw; margin-top: 0.35cqw; {{ $dragStyle('endorsement') }}">
                        {{ $facultyEndorsement }}
                    </p>
                </div>

                <!-- Footer Meta & Signatures -->
                @if($showSecondary && !empty($secondarySignatoryName))
                    <!-- Dual Signature Layout: 4 Columns in One Row -->
                    <div class="border-t {{ $theme['divider'] }} items-end text-center print-footer-grid"
                         style="display: grid; grid-template-columns: 23% 29% 18% 30%; align-items: end; gap: 0.5%; margin-top: 0.8cqw; padding-top: 1.0cqw;">
                        
                        <!-- Col 1: Verification QR + Date & Security Serial -->
                        <div class="text-left" style="padding-left: 1.2cqw;">
                            @if($showQrCode)
                                <a href="{{ $verifyUrl }}" target="_blank" title="Verify Credential: {{ $certificate->certificate_number }}" {!! $dragAttrs('qr') !!} class="inline-block bg-white rounded-xs shadow-xs border border-slate-200 hover:scale-105 transition-transform" style="width: 6.8cqw; height: 6.8cqw; padding: 0.35cqw; margin-bottom: 0.4cqw; {{ $dragStyle('qr') }}">
                                    {!! \App\Support\QrCodeGenerator::svg($verifyUrl, '#111827', '#ffffff', 0) !!}
                                </a>
                            @endif
                            <div {!! $dragAttrs('meta') !!} style="{{ $dragStyle('meta') }}">
                                @if(!empty($course->batch) && $course->show_batch)
                                    <span class="font-mono text-emerald-700 font-bold block" style="font-size: 0.95cqw; line-height: 1.3;">Batch: {{ $course->batch }}</span>
                                @endif
                                <span class="font-mono text-gray-500 block" style="font-size: 0.95cqw; line-height: 1.3;">Issue Date: {{ \Carbon\Carbon::parse($certificate->issue_date)->format('F d, Y') }}</span>
                                <span class="font-mono {{ $theme['inst_color'] }} font-bold block" style="font-size: 0.95cqw; line-height: 1.3;">Serial: {{ $certificate->certificate_number }}</span>
                            </div>
                        </div>

                        <!-- Col 2: Secondary Signatory (Faculty Chair / Lead Trainer) -->
                        <div class="text-center" {!! $dragAttrs('sig_secondary') !!} style="padding: 0 0.5cqw; {{ $dragStyle('sig_secondary') }}">
                            <div class="inline-flex items-end justify-center border-b border-gray-800 w-full mx-auto overflow-hidden" style="max-width: 22cqw; padding: 0 0.8cqw 0.35cqw;">
                                @if($signatureMode === 'upload')
                                    <img src="{{ $trainerSigSrc }}" alt="{{ $secondarySignatoryName }} Signature" class="w-auto object-contain mx-auto" style="height: 5.2cqw; max-width: 20cqw;">
                                @else
                                    <span class="acs-cert-sig-name font-script {{ $theme['sig_color'] }} whitespace-nowrap inline-block max-w-full" style="font-size: 3.1cqw; line-height: 1.05;">
                                        {{ $secondarySignatoryName }}
                                    </span>
                                @endif
                            </div>
                            @if($signatureMode !== 'upload')
                                <span class="font-extrabold {{ $theme['inst_color'] }} uppercase tracking-wider block" style="font-size: 1.1cqw; margin-top: 0.35cqw;">
                                    {{ $secondarySignatoryName }}
                                </span>
                            @endif
                            <span class="font-semibold text-gray-500 uppercase block truncate" style="font-size: {{ $signatureMode === 'upload' ? '0.95cqw' : '0.85cqw' }}; margin-top: {{ $signatureMode === 'upload' ? '0.45cqw' : '0' }};">
                                {{ $secondarySignatoryTitle }}
                            </span>
                        </div>

                        <!-- Col 3: Official Gold Seal with Red Ribbon -->
                        <div class="flex flex-col items-center justify-center self-center" {!! $dragAttrs('seal') !!} style="padding-bottom: 0.3cqw; {{ $dragStyle('seal') }}">
                            @if($showSeal)
                                <div class="print-seal relative mx-auto" style="width: 7.8cqw;">
                                    <img src="{{ asset('images/cert-official/gold-seal.png') }}"
                                         alt="Official ACS Seal"
                                         class="w-full h-auto object-contain block">
                                    @if($showSealText)
                                        <svg viewBox="0 0 200 200"
                                             style="position: absolute; left: 50%; top: 37.5%; transform: translate(-50%, -50%); width: 82%; height: auto; pointer-events: none;">
                                            <defs>
                                                <path id="acsLandSealTop1" d="M 38,100 A 62,62 0 1,1 162,100" />
                                                <path id="acsLandSealBot1" d="M 30,100 A 70,70 0 0,0 170,100" />
                                            </defs>
                                            <text fill="#5c3d0e" font-size="{{ $sealFontSize }}" font-weight="800" letter-spacing="1.6" font-family="Cinzel, serif">
                                                <textPath href="#acsLandSealTop1" startOffset="50%" text-anchor="middle">{{ strtoupper($sealLine1) }}</textPath>
                                            </text>
                                            <text fill="#5c3d0e" font-size="{{ max(7, round($sealFontSize * 0.88, 1)) }}" font-weight="800" letter-spacing="1.8" font-family="Cinzel, serif">
                                                <textPath href="#acsLandSealBot1" startOffset="50%" text-anchor="middle">{{ strtoupper($sealLine2) }}</textPath>
                                            </text>
                                        </svg>
                                    @endif
                                    @if($showSealLogo)
                                        <img src="{{ $certSealLogo }}"
                                             alt="ACS Seal Logo"
                                             onerror="this.onerror=null;this.src='{{ $defaultGoldLogo }}';"
                                             style="position: absolute; left: 50%; top: 37.5%; transform: translate(-50%, -50%); width: 42%; height: 42%; object-fit: contain; border-radius: 9999px; pointer-events: none;">
                                    @endif
                                </div>
                            @endif
                            <span class="sr-only">{{ $sealLine1 }} {{ $sealLine2 }}</span>
                        </div>

                        <!-- Col 4: Primary Signatory (Academic Director) -->
                        <div class="text-center" {!! $dragAttrs('sig_primary') !!} style="padding: 0 0.5cqw; {{ $dragStyle('sig_primary') }}">
                            <div class="inline-flex items-end justify-center border-b border-gray-800 w-full mx-auto overflow-hidden" style="max-width: 22cqw; padding: 0 0.8cqw 0.35cqw;">
                                @if($signatureMode === 'upload')
                                    <img src="{{ $governingSigSrc }}" alt="{{ $primarySignatoryName }} Signature" class="w-auto object-contain mx-auto" style="height: 5.2cqw; max-width: 20cqw;">
                                @else
                                    <span class="acs-cert-sig-name font-script {{ $theme['sig_color'] }} whitespace-nowrap inline-block max-w-full" style="font-size: 3.1cqw; line-height: 1.05;">
                                        {{ $primarySignatoryName }}
                                    </span>
                                @endif
                            </div>
                            @if($signatureMode !== 'upload')
                                <span class="font-extrabold {{ $theme['inst_color'] }} uppercase tracking-wider block" style="font-size: 1.1cqw; margin-top: 0.35cqw;">
                                    {{ $primarySignatoryName }}
                                </span>
                            @endif
                            <span class="font-semibold text-gray-500 uppercase block truncate" style="font-size: {{ $signatureMode === 'upload' ? '0.95cqw' : '0.85cqw' }}; margin-top: {{ $signatureMode === 'upload' ? '0.45cqw' : '0' }};">
                                {{ $primarySignatoryBoard }}
                            </span>
                        </div>

                    </div>
                @else
                    <!-- Single Signature Layout: 3 Columns in One Row -->
                    <div class="border-t {{ $theme['divider'] }} items-end text-center print-footer-grid"
                         style="display: grid; grid-template-columns: 33% 34% 33%; align-items: end; margin-top: 0.8cqw; padding-top: 1.0cqw;">
                        
                        <!-- Left: Verification QR + Date & Security Serial -->
                        <div class="text-left" style="padding-left: 1.2cqw;">
                            @if($showQrCode)
                                <a href="{{ $verifyUrl }}" target="_blank" title="Verify Credential: {{ $certificate->certificate_number }}" {!! $dragAttrs('qr') !!} class="inline-block bg-white rounded-xs shadow-xs border border-slate-200 hover:scale-105 transition-transform" style="width: 6.8cqw; height: 6.8cqw; padding: 0.35cqw; margin-bottom: 0.4cqw; {{ $dragStyle('qr') }}">
                                    {!! \App\Support\QrCodeGenerator::svg($verifyUrl, '#111827', '#ffffff', 0) !!}
                                </a>
                            @endif
                            <div {!! $dragAttrs('meta') !!} style="{{ $dragStyle('meta') }}">
                                @if(!empty($course->batch) && $course->show_batch)
                                    <span class="font-mono text-emerald-700 font-bold block" style="font-size: 0.95cqw; line-height: 1.3;">Batch: {{ $course->batch }}</span>
                                @endif
                                <span class="font-mono text-gray-500 block" style="font-size: 0.95cqw; line-height: 1.3;">Issue Date: {{ \Carbon\Carbon::parse($certificate->issue_date)->format('F d, Y') }}</span>
                                <span class="font-mono {{ $theme['inst_color'] }} font-bold block" style="font-size: 0.95cqw; line-height: 1.3;">Serial: {{ $certificate->certificate_number }}</span>
                            </div>
                        </div>

                        <!-- Center: Official Gold Seal with Red Ribbon -->
                        <div class="flex flex-col items-center justify-center self-center" {!! $dragAttrs('seal') !!} style="padding-bottom: 0.3cqw; {{ $dragStyle('seal') }}">
                            @if($showSeal)
                                <div class="print-seal relative mx-auto" style="width: 7.8cqw;">
                                    <img src="{{ asset('images/cert-official/gold-seal.png') }}"
                                         alt="Official ACS Seal"
                                         class="w-full h-auto object-contain block">
                                    @if($showSealText)
                                        <svg viewBox="0 0 200 200"
                                             style="position: absolute; left: 50%; top: 37.5%; transform: translate(-50%, -50%); width: 82%; height: auto; pointer-events: none;">
                                            <defs>
                                                <path id="acsLandSealTop2" d="M 38,100 A 62,62 0 1,1 162,100" />
                                                <path id="acsLandSealBot2" d="M 30,100 A 70,70 0 0,0 170,100" />
                                            </defs>
                                            <text fill="#5c3d0e" font-size="{{ $sealFontSize }}" font-weight="800" letter-spacing="1.6" font-family="Cinzel, serif">
                                                <textPath href="#acsLandSealTop2" startOffset="50%" text-anchor="middle">{{ strtoupper($sealLine1) }}</textPath>
                                            </text>
                                            <text fill="#5c3d0e" font-size="{{ max(7, round($sealFontSize * 0.88, 1)) }}" font-weight="800" letter-spacing="1.8" font-family="Cinzel, serif">
                                                <textPath href="#acsLandSealBot2" startOffset="50%" text-anchor="middle">{{ strtoupper($sealLine2) }}</textPath>
                                            </text>
                                        </svg>
                                    @endif
                                    @if($showSealLogo)
                                        <img src="{{ $certSealLogo }}"
                                             alt="ACS Seal Logo"
                                             onerror="this.onerror=null;this.src='{{ $defaultGoldLogo }}';"
                                             style="position: absolute; left: 50%; top: 37.5%; transform: translate(-50%, -50%); width: 42%; height: 42%; object-fit: contain; border-radius: 9999px; pointer-events: none;">
                                    @endif
                                </div>
                            @endif
                            <span class="sr-only">{{ $sealLine1 }} {{ $sealLine2 }}</span>
                        </div>

                        <!-- Right: Primary Signatory -->
                        <div class="text-center" {!! $dragAttrs('sig_primary') !!} style="padding: 0 0.5cqw; {{ $dragStyle('sig_primary') }}">
                            <div class="inline-flex items-end justify-center border-b border-gray-800 w-full mx-auto overflow-hidden" style="max-width: 22cqw; padding: 0 0.8cqw 0.35cqw;">
                                @if($signatureMode === 'upload')
                                    <img src="{{ $governingSigSrc }}" alt="{{ $primarySignatoryName }} Signature" class="w-auto object-contain mx-auto" style="height: 5.2cqw; max-width: 20cqw;">
                                @else
                                    <span class="acs-cert-sig-name font-script {{ $theme['sig_color'] }} whitespace-nowrap inline-block max-w-full" style="font-size: 3.1cqw; line-height: 1.05;">
                                        {{ $primarySignatoryName }}
                                    </span>
                                @endif
                            </div>
                            @if($signatureMode !== 'upload')
                                <span class="font-extrabold {{ $theme['inst_color'] }} uppercase tracking-wider block" style="font-size: 1.1cqw; margin-top: 0.35cqw;">
                                    {{ $primarySignatoryName }}
                                </span>
                            @endif
                            <span class="font-semibold text-gray-500 uppercase block truncate" style="font-size: {{ $signatureMode === 'upload' ? '0.95cqw' : '0.85cqw' }}; margin-top: {{ $signatureMode === 'upload' ? '0.45cqw' : '0' }};">
                                {{ $primarySignatoryBoard }}
                            </span>
                        </div>

                    </div>
                @endif

                <!-- Bottom QR Verification Link Hint -->
                <div class="text-center text-gray-400 print-qr-note" style="font-size: 0.85cqw; margin-top: 0.8cqw;">
                    Online Registry Verification: <a href="{{ route('certificate.verify', $certificate->certificate_number) }}" class="underline text-gray-600 hover:text-[#c30102]">{{ url('/verify-certificate/' . $certificate->certificate_number) }}</a>
                </div>

                </div><!-- /.relative.z-10 -->
            </div>

        </div>
    @endif

    <script>
        (function () {
            function fitSingleLineText(selector, minPx) {
                document.querySelectorAll(selector).forEach(function (el) {
                    var parent = el.parentElement;
                    if (!parent) return;

                    var baseCqw = el.getAttribute('data-base-cqw');
                    if (baseCqw) {
                        el.style.fontSize = baseCqw;
                    } else {
                        el.style.fontSize = '';
                    }

                    var style = window.getComputedStyle(parent);
                    var padLeft = parseFloat(style.paddingLeft) || 0;
                    var padRight = parseFloat(style.paddingRight) || 0;
                    var maxWidth = (parent.clientWidth - padLeft - padRight) * 0.94;
                    if (maxWidth <= 0) return;

                    var currentPx = parseFloat(window.getComputedStyle(el).fontSize) || 24;
                    var guard = 0;
                    while (el.scrollWidth > maxWidth && currentPx > minPx && guard < 40) {
                        var ratio = maxWidth / el.scrollWidth;
                        var nextPx = Math.max(minPx, Math.floor(currentPx * ratio * 10) / 10);
                        if (nextPx >= currentPx) {
                            nextPx = currentPx - 1;
                        }
                        el.style.fontSize = nextPx + 'px';
                        currentPx = nextPx;
                        guard++;
                    }
                });
            }

            function fitCertRecipientNames() {
                fitSingleLineText('.acs-cert-recipient-name', 12);
                fitSingleLineText('.acs-cert-sig-name', 10);
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', fitCertRecipientNames);
            } else {
                fitCertRecipientNames();
            }
            window.addEventListener('load', fitCertRecipientNames);
            window.addEventListener('resize', fitCertRecipientNames);
            window.addEventListener('beforeprint', fitCertRecipientNames);
            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(fitCertRecipientNames);
            }

            @if($isAdminViewer)
            // Admin Drag-and-Drop & Resize Layout Editor
            var editBtn = document.getElementById('acsEditLayoutBtn');
            var saveBtn = document.getElementById('acsSaveLayoutBtn');
            var resetBtn = document.getElementById('acsResetLayoutBtn');
            var sizeControls = document.getElementById('acsSizeControls');
            var selectedLabel = document.getElementById('acsSelectedLabel');
            var scaleValueEl = document.getElementById('acsScaleValue');
            var scaleDownBtn = document.getElementById('acsScaleDown');
            var scaleUpBtn = document.getElementById('acsScaleUp');
            var scaleResetBtn = document.getElementById('acsScaleReset');
            var certWrapper = document.querySelector('.certificate-wrapper');
            if (editBtn && certWrapper) {
                var editActive = false;
                var activeDrag = null;
                var activeResize = null;
                var selectedEl = null;

                var snapGuideV = document.createElement('div');
                snapGuideV.className = 'acs-snap-guide-v';
                certWrapper.appendChild(snapGuideV);

                function clearResizeHandles(el) {
                    if (!el) return;
                    el.querySelectorAll('.acs-resize-handle').forEach(function (h) { h.remove(); });
                }

                function attachResizeHandles(el) {
                    clearResizeHandles(el);
                    ['nw', 'ne', 'sw', 'se'].forEach(function (corner) {
                        var h = document.createElement('span');
                        h.className = 'acs-resize-handle';
                        h.setAttribute('data-corner', corner);
                        el.appendChild(h);
                    });
                }

                function applyTransform(el, dx, dy, sc) {
                    if (typeof sc === 'undefined') {
                        sc = parseFloat(el.getAttribute('data-scale') || '1') || 1;
                    }
                    el.setAttribute('data-dx', dx.toFixed(2));
                    el.setAttribute('data-dy', dy.toFixed(2));
                    el.setAttribute('data-scale', sc.toFixed(2));
                    var parts = [];
                    if (Math.abs(dx) >= 0.01 || Math.abs(dy) >= 0.01) {
                        parts.push('translate(' + dx.toFixed(2) + 'cqw, ' + dy.toFixed(2) + 'cqw)');
                    }
                    if (Math.abs(sc - 1) >= 0.01) {
                        parts.push('scale(' + sc.toFixed(2) + ')');
                    }
                    el.style.transform = parts.join(' ');
                }

                function selectElement(el) {
                    if (selectedEl && selectedEl !== el) {
                        selectedEl.classList.remove('acs-drag-selected');
                        clearResizeHandles(selectedEl);
                    }
                    selectedEl = el;
                    if (!el) {
                        if (selectedLabel) selectedLabel.textContent = 'Select item';
                        if (scaleValueEl) scaleValueEl.textContent = '100%';
                        return;
                    }
                    el.classList.add('acs-drag-selected');
                    attachResizeHandles(el);
                    var key = el.getAttribute('data-drag-key') || 'item';
                    var sc = parseFloat(el.getAttribute('data-scale') || '1') || 1;
                    if (selectedLabel) selectedLabel.textContent = key.replace(/_/g, ' ');
                    if (scaleValueEl) scaleValueEl.textContent = Math.round(sc * 100) + '%';
                }

                function collectOffsets() {
                    var offsets = {};
                    certWrapper.querySelectorAll('[data-drag-key]').forEach(function (el) {
                        var key = el.getAttribute('data-drag-key');
                        var dx = parseFloat(el.getAttribute('data-dx') || '0') || 0;
                        var dy = parseFloat(el.getAttribute('data-dy') || '0') || 0;
                        var sc = parseFloat(el.getAttribute('data-scale') || '1') || 1;
                        if (Math.abs(dx) >= 0.01 || Math.abs(dy) >= 0.01 || Math.abs(sc - 1) >= 0.01) {
                            offsets[key] = {
                                x: Number(dx.toFixed(2)),
                                y: Number(dy.toFixed(2)),
                                s: Number(sc.toFixed(2)),
                            };
                        }
                    });
                    return offsets;
                }

                async function persistOffsets(offsets) {
                    var res = await fetch(@json(route('admin.certificates.layout.save')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': @json(csrf_token()),
                        },
                        body: JSON.stringify({
                            template: @json($template),
                            offsets: offsets,
                        }),
                    });
                    if (!res.ok) throw new Error('Save failed');
                    return res.json();
                }

                editBtn.addEventListener('click', function () {
                    editActive = !editActive;
                    certWrapper.classList.toggle('acs-edit-mode', editActive);
                    if (saveBtn) saveBtn.classList.toggle('hidden', !editActive);
                    if (resetBtn) resetBtn.classList.toggle('hidden', !editActive);
                    if (sizeControls) {
                        sizeControls.classList.toggle('hidden', !editActive);
                        sizeControls.classList.toggle('flex', editActive);
                    }
                    if (!editActive) selectElement(null);
                    editBtn.innerHTML = editActive
                        ? '<i class="fas fa-times"></i> <span>Done Editing</span>'
                        : '<i class="fas fa-arrows-alt"></i> <span>Edit Layout</span>';
                });

                function nudgeScale(delta, resetToOne) {
                    if (!selectedEl) return;
                    var dx = parseFloat(selectedEl.getAttribute('data-dx') || '0') || 0;
                    var dy = parseFloat(selectedEl.getAttribute('data-dy') || '0') || 0;
                    var sc = resetToOne ? 1 : ((parseFloat(selectedEl.getAttribute('data-scale') || '1') || 1) + delta);
                    sc = Math.max(0.5, Math.min(2.0, sc));
                    applyTransform(selectedEl, dx, dy, sc);
                    if (scaleValueEl) scaleValueEl.textContent = Math.round(sc * 100) + '%';
                }
                if (scaleDownBtn) scaleDownBtn.addEventListener('click', function () { nudgeScale(-0.05, false); });
                if (scaleUpBtn) scaleUpBtn.addEventListener('click', function () { nudgeScale(0.05, false); });
                if (scaleResetBtn) scaleResetBtn.addEventListener('click', function () { nudgeScale(0, true); });

                certWrapper.addEventListener('pointerdown', function (e) {
                    if (!editActive) return;
                    var handle = e.target.closest('.acs-resize-handle');
                    if (handle && selectedEl) {
                        e.preventDefault();
                        e.stopPropagation();
                        var elRect = selectedEl.getBoundingClientRect();
                        activeResize = {
                            el: selectedEl,
                            corner: handle.getAttribute('data-corner'),
                            startX: e.clientX,
                            startY: e.clientY,
                            initDx: parseFloat(selectedEl.getAttribute('data-dx') || '0') || 0,
                            initDy: parseFloat(selectedEl.getAttribute('data-dy') || '0') || 0,
                            initSc: parseFloat(selectedEl.getAttribute('data-scale') || '1') || 1,
                            baseDim: Math.max(elRect.width, 60),
                        };
                        return;
                    }
                    var target = e.target.closest('[data-drag-key]');
                    if (!target || !certWrapper.contains(target)) {
                        selectElement(null);
                        return;
                    }
                    e.preventDefault();
                    selectElement(target);
                    var rect = certWrapper.getBoundingClientRect();
                    activeDrag = {
                        el: target,
                        startX: e.clientX,
                        startY: e.clientY,
                        initDx: parseFloat(target.getAttribute('data-dx') || '0') || 0,
                        initDy: parseFloat(target.getAttribute('data-dy') || '0') || 0,
                        initSc: parseFloat(target.getAttribute('data-scale') || '1') || 1,
                        cqwPx: Math.max(rect.width / 100, 1),
                    };
                    if (target.setPointerCapture) {
                        try { target.setPointerCapture(e.pointerId); } catch (err) {}
                    }
                });

                window.addEventListener('pointermove', function (e) {
                    if (activeResize) {
                        var signX = (activeResize.corner === 'ne' || activeResize.corner === 'se') ? 1 : -1;
                        var deltaPx = (e.clientX - activeResize.startX) * signX;
                        var nextSc = Math.max(0.5, Math.min(2.0, activeResize.initSc + (deltaPx / activeResize.baseDim)));
                        applyTransform(activeResize.el, activeResize.initDx, activeResize.initDy, nextSc);
                        if (scaleValueEl) scaleValueEl.textContent = Math.round(nextSc * 100) + '%';
                        return;
                    }
                    if (!activeDrag) return;
                    var dx = activeDrag.initDx + (e.clientX - activeDrag.startX) / activeDrag.cqwPx;
                    var dy = activeDrag.initDy + (e.clientY - activeDrag.startY) / activeDrag.cqwPx;
                    if (Math.abs(dx) < 0.6) {
                        dx = 0;
                        snapGuideV.style.display = 'block';
                    } else {
                        snapGuideV.style.display = 'none';
                    }
                    dx = Math.max(-60, Math.min(60, dx));
                    dy = Math.max(-60, Math.min(60, dy));
                    applyTransform(activeDrag.el, dx, dy, activeDrag.initSc);
                });

                window.addEventListener('pointerup', function () {
                    activeDrag = null;
                    activeResize = null;
                    snapGuideV.style.display = 'none';
                });

                window.addEventListener('keydown', function (e) {
                    if (!editActive || !selectedEl) return;
                    if (!['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(e.key)) return;
                    e.preventDefault();
                    var step = e.shiftKey ? 2 : 0.25;
                    var dx = parseFloat(selectedEl.getAttribute('data-dx') || '0') || 0;
                    var dy = parseFloat(selectedEl.getAttribute('data-dy') || '0') || 0;
                    var sc = parseFloat(selectedEl.getAttribute('data-scale') || '1') || 1;
                    if (e.key === 'ArrowLeft') dx -= step;
                    if (e.key === 'ArrowRight') dx += step;
                    if (e.key === 'ArrowUp') dy -= step;
                    if (e.key === 'ArrowDown') dy += step;
                    dx = Math.max(-60, Math.min(60, dx));
                    dy = Math.max(-60, Math.min(60, dy));
                    applyTransform(selectedEl, dx, dy, sc);
                });

                if (saveBtn) {
                    saveBtn.addEventListener('click', async function () {
                        var prevHtml = saveBtn.innerHTML;
                        saveBtn.disabled = true;
                        saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Saving...</span>';
                        try {
                            await persistOffsets(collectOffsets());
                            saveBtn.innerHTML = '<i class="fas fa-check"></i> <span>Saved!</span>';
                            setTimeout(function () {
                                saveBtn.innerHTML = prevHtml;
                                saveBtn.disabled = false;
                            }, 1400);
                        } catch (err) {
                            saveBtn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> <span>Error</span>';
                            alert('Layout could not be saved. If you just uploaded new files to production, please visit /admin/clear-cache and try again.');
                            setTimeout(function () {
                                saveBtn.innerHTML = prevHtml;
                                saveBtn.disabled = false;
                            }, 1600);
                        }
                    });
                }

                if (resetBtn) {
                    resetBtn.addEventListener('click', async function () {
                        certWrapper.querySelectorAll('[data-drag-key]').forEach(function (el) {
                            applyTransform(el, 0, 0, 1);
                        });
                        if (selectedEl) selectElement(selectedEl);
                        try {
                            await persistOffsets({});
                        } catch (err) {}
                    });
                }
            }
            @endif
        })();
    </script>
</body>
</html>
