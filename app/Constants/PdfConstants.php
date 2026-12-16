<?php

namespace App\Constants;

/**
 * Constants for PDF configuration and overrides.
 * Vetted by SOSIOMEN - Manual Review Required by Senior Engineer/Manager
 */
class PdfConstants
{
    // --- Key Prefixes ---
    public const PREFIX_OVERRIDE = 'pdf_override_';

    public const PREFIX_CONTENT = 'pdf_content_';

    // --- Override Suffixes ---
    public const KEY_FONT_FAMILY = 'font_family';

    public const KEY_FONT_SIZE = 'font_size';

    public const KEY_PAPER_SIZE = 'paper_size';

    public const KEY_ORIENTATION = 'orientation';

    public const KEY_MARGIN_TOP = 'margin_top';

    public const KEY_MARGIN_RIGHT = 'margin_right';

    public const KEY_MARGIN_BOTTOM = 'margin_bottom';

    public const KEY_MARGIN_LEFT = 'margin_left';

    public const KEY_SHOW_LOGO = 'show_logo';

    public const KEY_COVER_TITLE = 'cover_title';

    public const KEY_COVER_SUBTITLE = 'cover_subtitle';

    public const KEY_COVER_SHOW_TEAM = 'cover_show_team';

    // --- Content Suffixes ---
    public const KEY_INTRO = 'intro';

    public const KEY_OUTRO = 'outro';

    // --- Valid Options ---
    public const PAPER_SIZES = ['a4', 'folio', 'letter', 'legal'];

    public const ORIENTATIONS = ['portrait', 'landscape'];

    // --- Global Setting Keys (Family A) ---
    public const GLOBAL_FONT_FAMILY = 'pdf_font_family';

    public const GLOBAL_BODY_FONT_SIZE = 'pdf_body_font_size';

    public const GLOBAL_LAYOUT_COMPACT = 'pdf_layout_compact';

    public const GLOBAL_SHOW_LOGO = 'pdf_show_logo';

    public const GLOBAL_PAGE_MARGIN = 'pdf_page_margin';

    public const GLOBAL_PAPER_SIZE = 'pdf_paper_size';

    public const GLOBAL_ORIENTATION = 'pdf_orientation';

    public const GLOBAL_LOGO_POSITION = 'pdf_logo_position';

    public const GLOBAL_LOGO_SIZE = 'pdf_logo_size';

    public const GLOBAL_LINE_HEIGHT = 'pdf_line_height';

    public const GLOBAL_PARAGRAPH_SPACING = 'pdf_paragraph_spacing';

    public const GLOBAL_PARAGRAPH_INDENT = 'pdf_paragraph_indent';

    public const GLOBAL_MARGIN_TOP = 'pdf_margin_top';

    public const GLOBAL_MARGIN_RIGHT = 'pdf_margin_right';

    public const GLOBAL_MARGIN_BOTTOM = 'pdf_margin_bottom';

    public const GLOBAL_MARGIN_LEFT = 'pdf_margin_left';

    public const GLOBAL_COVER_TITLE = 'pdf_cover_title';

    public const GLOBAL_COVER_SUBTITLE = 'pdf_cover_subtitle';

    public const GLOBAL_COVER_SHOW_TEAM = 'pdf_cover_show_team';

    public const GLOBAL_APPROVAL_CUSTOM_TEXT = 'pdf_approval_custom_text';

    // --- Global Setting Keys (Family B) ---
    public const REPORT_FONT_FAMILY = 'pdf_report_font_family';

    public const REPORT_FONT_SIZE = 'pdf_report_font_size';

    public const REPORT_LINE_HEIGHT = 'pdf_report_line_height';

    // --- Global Setting Keys (Family C: Proposal & Laporan Akhir) ---
    public const PROPOSAL_FONT_FAMILY = 'pdf_proposal_font_family';

    public const PROPOSAL_FONT_SIZE = 'pdf_proposal_font_size';

    public const PROPOSAL_LINE_HEIGHT = 'pdf_proposal_line_height';

    // --- Visibility Setting Keys (Family C: Proposal) ---
    public const PROPOSAL_SHOW_COVER = 'pdf_proposal_show_cover';

    public const PROPOSAL_SHOW_SUBSTANCE = 'pdf_proposal_show_substance';

    public const PROPOSAL_SHOW_APPROVAL = 'pdf_proposal_show_approval';

    public const PROPOSAL_SHOW_DOCS = 'pdf_proposal_show_docs';

    public const PROPOSAL_SHOW_OTHER_DOCS = 'pdf_proposal_show_other_docs';

    public const PROPOSAL_SHOW_OUTRO = 'pdf_proposal_show_outro';

    // --- Visibility Setting Keys (Family C: Report) ---
    public const REPORT_SHOW_COVER = 'pdf_report_show_cover';

    public const REPORT_SHOW_BASIC_INFO = 'pdf_report_show_basic_info';

    public const REPORT_SHOW_APPROVAL = 'pdf_report_show_approval';

    public const REPORT_SHOW_REALIZATION = 'pdf_report_show_realization';

    public const REPORT_SHOW_LOGBOOK = 'pdf_report_show_logbook';

    public const REPORT_SHOW_DOCS = 'pdf_report_show_docs';

    public const REPORT_SHOW_OTHER_DOCS = 'pdf_report_show_other_docs';

    public const REPORT_SHOW_OUTRO = 'pdf_report_show_outro';

    /**
     * Helper to get full override key for a module.
     */
    public static function overrideKey(string $moduleKey, string $suffix): string
    {
        return self::PREFIX_OVERRIDE."{$moduleKey}_{$suffix}";
    }

    /**
     * Helper to get full content key for a module.
     */
    public static function contentKey(string $moduleKey, string $suffix): string
    {
        return self::PREFIX_CONTENT."{$moduleKey}_{$suffix}";
    }

    /** Font families the PDF renderer (Dompdf) has available. */
    public const ALLOWED_FONT_FAMILIES = [
        'Arial', 'Helvetica', 'Times New Roman', 'Times', 'Georgia', 'Verdana',
        'Courier New', 'Courier', 'DejaVu Sans', 'DejaVu Serif',
        'Liberation Sans', 'Liberation Serif', 'serif', 'sans-serif', 'monospace',
    ];

    /**
     * Reduce an arbitrary font-family setting to the allowed families.
     * The value is printed unescaped into PDF stylesheets, so anything
     * outside the allowlist (CSS delimiters, url(), expressions) is dropped.
     */
    public static function sanitizeFontFamily(string $value, string $fallback = 'Arial, Helvetica, sans-serif'): string
    {
        $allowed = [];
        foreach (self::ALLOWED_FONT_FAMILIES as $family) {
            $allowed[strtolower($family)] = $family;
        }

        $found = [];
        foreach ($allowed as $key => $family) {
            if (preg_match('/(?<![\w-])'.preg_quote($key, '/').'(?![\w-])/i', $value, $m, PREG_OFFSET_CAPTURE)) {
                $found[$m[0][1]] = $family;
            }
        }
        ksort($found);

        return $found !== [] ? implode(', ', array_values(array_unique($found))) : $fallback;
    }
}
