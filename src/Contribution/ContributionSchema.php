<?php

declare(strict_types=1);

namespace SystemValuation\Contribution;

/**
 * Fields of a contributed project, from data/local/DICTIONARY.md (v0.1).
 *
 * Fields the contributor does not type are left out: project_id (given at
 * anonymisation), submitted_year (set on save) and build_category (derived from
 * ai_code_share). Raw-only identifying fields (contact_email, organisation_name,
 * client_name, project_name) are never collected by the web form.
 */
final class ContributionSchema
{
    public const VERSION = 'system-valuation/contribution@0.1';

    /** Fields of template.csv the validator fills in itself, not the contributor. */
    public const DERIVED = ['project_id', 'submitted_year', 'build_category'];

    /** Size groups: at least one field of one group must be filled. */
    public const SIZE_FIELDS = [
        'actors_simple', 'actors_average', 'actors_complex', 'usecases_simple', 'usecases_average', 'usecases_complex',
        'fp_ilf', 'fp_eif', 'fp_ei', 'fp_eo', 'fp_eq', 'fp_unadjusted', 'screens', 'integrations', 'user_roles', 'kloc',
    ];

    /** ai_code_share -> build_category (DICTIONARY.md §2; thresholds to be reviewed after the pilot). */
    public const BUILD_CATEGORY_BY_AI_SHARE = [
        '0' => 'traditional', '1_10' => 'traditional', '11_50' => 'ai_assisted',
        '51_90' => 'ai_generated', '91_100' => 'ai_generated', 'unknown' => null,
    ];

    /** Implied rate cost_myr / effort_hours outside this range is flagged for manual review. */
    public const RATE_REVIEW_RANGE = [10, 1000];

    /**
     * name => spec. Types: enum, multi (subset joined by ";"), int, number, year, text.
     * Sections follow DICTIONARY.md.
     *
     * @var array<string, array{section: string, type: string, required?: bool, options?: list<string>, min?: int|float, max?: int|float}>
     */
    public const FIELDS = [
        'contributor_type' => ['section' => 'context', 'type' => 'enum', 'required' => true, 'options' => ['vendor', 'freelancer', 'in_house', 'student', 'academic']],
        'client_type' => ['section' => 'context', 'type' => 'enum', 'required' => true, 'options' => ['government', 'glc', 'private_large', 'private_sme', 'ngo', 'internal', 'academic', 'none']],
        'domain' => ['section' => 'context', 'type' => 'enum', 'required' => true, 'options' => ['finance', 'education', 'health', 'retail', 'logistics', 'manufacturing', 'public_service', 'hospitality', 'other']],
        'project_type' => ['section' => 'context', 'type' => 'enum', 'required' => true, 'options' => ['new', 'enhancement', 'migration']],
        'platform' => ['section' => 'context', 'type' => 'enum', 'required' => true, 'options' => ['web', 'mobile', 'desktop', 'web_mobile', 'embedded', 'other']],
        'year_end' => ['section' => 'context', 'type' => 'year', 'required' => true, 'min' => 1990],
        'duration_months' => ['section' => 'context', 'type' => 'number', 'required' => true, 'min' => 0.25, 'max' => 240],

        'ai_code_share' => ['section' => 'ai', 'type' => 'enum', 'required' => true, 'options' => ['0', '1_10', '11_50', '51_90', '91_100', 'unknown']],
        'ai_tools' => ['section' => 'ai', 'type' => 'text', 'max' => 300],
        'ai_cost_myr' => ['section' => 'ai', 'type' => 'number', 'min' => 0],
        'ai_review_share' => ['section' => 'ai', 'type' => 'enum', 'options' => ['low', 'medium', 'high', 'unknown']],

        'actors_simple' => ['section' => 'size_ucp', 'type' => 'int', 'min' => 0, 'max' => 10000],
        'actors_average' => ['section' => 'size_ucp', 'type' => 'int', 'min' => 0, 'max' => 10000],
        'actors_complex' => ['section' => 'size_ucp', 'type' => 'int', 'min' => 0, 'max' => 10000],
        'usecases_simple' => ['section' => 'size_ucp', 'type' => 'int', 'min' => 0, 'max' => 10000],
        'usecases_average' => ['section' => 'size_ucp', 'type' => 'int', 'min' => 0, 'max' => 10000],
        'usecases_complex' => ['section' => 'size_ucp', 'type' => 'int', 'min' => 0, 'max' => 10000],
        'fp_ilf' => ['section' => 'size_fp', 'type' => 'int', 'min' => 0, 'max' => 100000],
        'fp_eif' => ['section' => 'size_fp', 'type' => 'int', 'min' => 0, 'max' => 100000],
        'fp_ei' => ['section' => 'size_fp', 'type' => 'int', 'min' => 0, 'max' => 100000],
        'fp_eo' => ['section' => 'size_fp', 'type' => 'int', 'min' => 0, 'max' => 100000],
        'fp_eq' => ['section' => 'size_fp', 'type' => 'int', 'min' => 0, 'max' => 100000],
        'fp_unadjusted' => ['section' => 'size_fp', 'type' => 'number', 'min' => 0, 'max' => 1000000],
        'screens' => ['section' => 'size_proxy', 'type' => 'int', 'min' => 0, 'max' => 100000],
        'integrations' => ['section' => 'size_proxy', 'type' => 'int', 'min' => 0, 'max' => 10000],
        'user_roles' => ['section' => 'size_proxy', 'type' => 'int', 'min' => 0, 'max' => 10000],
        'kloc' => ['section' => 'size_proxy', 'type' => 'number', 'min' => 0, 'max' => 100000],

        'effort_hours' => ['section' => 'effort', 'type' => 'number', 'required' => true, 'min' => 1, 'max' => 10000000],
        'effort_source' => ['section' => 'effort', 'type' => 'enum', 'required' => true, 'options' => ['timesheet', 'reconstructed', 'estimate']],
        'phases_covered' => ['section' => 'effort', 'type' => 'multi', 'required' => true, 'options' => ['req', 'design', 'build', 'test', 'deploy', 'pm']],
        'team_size_peak' => ['section' => 'effort', 'type' => 'int', 'required' => true, 'min' => 1, 'max' => 10000],
        'team_experience' => ['section' => 'effort', 'type' => 'enum', 'options' => ['junior', 'mixed', 'senior']],

        'rate_myr_hour' => ['section' => 'money', 'type' => 'number', 'min' => 0],
        'cost_myr' => ['section' => 'money', 'type' => 'number', 'min' => 0],
        'price_quoted_myr' => ['section' => 'money', 'type' => 'number', 'min' => 0],
        'price_final_myr' => ['section' => 'money', 'type' => 'number', 'min' => 0],
        'pricing_model' => ['section' => 'money', 'type' => 'enum', 'options' => ['fixed', 'time_material', 'retainer', 'grant', 'none', 'other']],
        'maintenance_months' => ['section' => 'money', 'type' => 'int', 'min' => 0, 'max' => 240],
        'benefit_type' => ['section' => 'money', 'type' => 'multi', 'options' => ['time_saving', 'revenue', 'cost_reduction', 'compliance', 'other']],
        'benefit_myr_year' => ['section' => 'money', 'type' => 'number', 'min' => 0],
        'benefit_basis' => ['section' => 'money', 'type' => 'enum', 'options' => ['measured', 'client_estimate', 'own_estimate', 'unknown']],

        'ip_owner' => ['section' => 'quality', 'type' => 'enum', 'options' => ['client', 'developer', 'shared', 'unclear']],
        'ai_ip_concern' => ['section' => 'quality', 'type' => 'enum', 'options' => ['yes', 'no', 'unsure']],
        'confidence' => ['section' => 'quality', 'type' => 'int', 'required' => true, 'min' => 1, 'max' => 5],
        'notes' => ['section' => 'quality', 'type' => 'text', 'max' => 2000],
    ];

    /** Consent statements from docs/data-collection/CONSENT.md; 1-4 must be yes. Statement 6 (contact) is not offered: no email is collected. */
    public const CONSENT = [
        'consent_read' => true,
        'consent_voluntary' => true,
        'consent_right_to_share' => true,
        'consent_use' => true,
        'consent_open_publish' => false,
    ];

    /** @return list<string> */
    public static function sections(): array
    {
        return array_values(array_unique(array_column(self::FIELDS, 'section')));
    }
}
