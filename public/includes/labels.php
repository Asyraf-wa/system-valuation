<?php
/*
  Translated labels for the contribution form: sections, fields and options
  (field names and option values come from src/Contribution/ContributionSchema.php).
*/

function contribution_sections(): array
{
    return [
        'context' => __('About the project'),
        'ai' => __('Use of AI'),
        'size_ucp' => __('Size: use cases'),
        'size_fp' => __('Size: function points'),
        'size_proxy' => __('Size: other measures'),
        'effort' => __('Effort and team'),
        'money' => __('Cost, price and value'),
        'quality' => __('Ownership and data quality'),
    ];
}

/** [label, hint] for a field. */
function contribution_field(string $name): array
{
    return match ($name) {
        'contributor_type' => [__('Who built the system?'), ''],
        'client_type' => [__('Who was the client?'), __('Choose "no client" for a student project.')],
        'domain' => [__('Sector'), ''],
        'project_type' => [__('Type of work'), ''],
        'platform' => [__('Main platform'), ''],
        'year_end' => [__('Year finished'), ''],
        'duration_months' => [__('Duration (months)'), __('From start to hand-over.')],
        'ai_code_share' => [__('Share of the final code written by AI tools'), __('Your best estimate.')],
        'ai_tools' => [__('AI tools used'), __('Kinds or names, separated by ";". Optional.')],
        'ai_cost_myr' => [__('AI subscription or token cost (RM)'), ''],
        'ai_review_share' => [__('Human effort spent reviewing and fixing AI code'), ''],
        'actors_simple' => [__('Actors: simple'), __('Another system through an API')],
        'actors_average' => [__('Actors: average'), __('Another system through a protocol, or a person through a text interface')],
        'actors_complex' => [__('Actors: complex'), __('A person through a graphical interface')],
        'usecases_simple' => [__('Use cases: simple'), __('3 steps or fewer')],
        'usecases_average' => [__('Use cases: average'), __('4 to 7 steps')],
        'usecases_complex' => [__('Use cases: complex'), __('More than 7 steps')],
        'fp_ilf' => [__('Internal logical files (ILF)'), ''],
        'fp_eif' => [__('External interface files (EIF)'), ''],
        'fp_ei' => [__('External inputs (EI)'), ''],
        'fp_eo' => [__('External outputs (EO)'), ''],
        'fp_eq' => [__('External inquiries (EQ)'), ''],
        'fp_unadjusted' => [__('Unadjusted function points (total)'), ''],
        'screens' => [__('Unique screens or pages'), ''],
        'integrations' => [__('External systems integrated'), ''],
        'user_roles' => [__('User roles'), ''],
        'kloc' => [__('Thousands of lines of code (KLOC)'), __('Without comments and blank lines, e.g. counted with scc.')],
        'effort_hours' => [__('Total effort (person-hours)'), __('All team members, for the phases ticked below.')],
        'effort_source' => [__('Where does the effort figure come from?'), ''],
        'phases_covered' => [__('Phases included in the effort'), ''],
        'team_size_peak' => [__('Largest team size at one time'), ''],
        'team_experience' => [__('Experience of most of the team'), ''],
        'rate_myr_hour' => [__('Average hourly rate (RM)'), __('Salary plus overhead, or the freelance rate.')],
        'cost_myr' => [__('Actual internal cost to build (RM)'), ''],
        'price_quoted_myr' => [__('First quoted price (RM)'), ''],
        'price_final_myr' => [__('Final price paid by the client (RM)'), ''],
        'pricing_model' => [__('Pricing model'), ''],
        'maintenance_months' => [__('Months of support included in the price'), ''],
        'benefit_type' => [__('Main benefits to the client'), ''],
        'benefit_myr_year' => [__('Estimated benefit to the client per year (RM)'), ''],
        'benefit_basis' => [__('Basis of the benefit estimate'), ''],
        'ip_owner' => [__('Who owns the code (IP) under the contract?'), ''],
        'ai_ip_concern' => [__('Was ownership of AI-generated code ever raised?'), ''],
        'confidence' => [__('How sure are you of the effort and cost figures?'), __('1 = a guess, 5 = complete records.')],
        'notes' => [__('Notes'), __('Anything else useful. Do not include names of people, companies, clients or places.')],
        default => [$name, ''],
    };
}

function contribution_option(string $field, string $value): string
{
    $labels = [
        'contributor_type' => ['vendor' => __('Software company (vendor)'), 'freelancer' => __('Freelancer'), 'in_house' => __('In-house team'), 'student' => __('Student'), 'academic' => __('Academic or researcher')],
        'client_type' => ['government' => __('Government'), 'glc' => __('Government-linked company (GLC)'), 'private_large' => __('Large private company'), 'private_sme' => __('Small or medium business (SME)'), 'ngo' => __('NGO'), 'internal' => __('Internal (own organisation)'), 'academic' => __('University or school'), 'none' => __('No client')],
        'domain' => ['finance' => __('Finance'), 'education' => __('Education'), 'health' => __('Health'), 'retail' => __('Retail'), 'logistics' => __('Logistics'), 'manufacturing' => __('Manufacturing'), 'public_service' => __('Public service'), 'hospitality' => __('Hospitality'), 'other' => __('Other')],
        'project_type' => ['new' => __('New system'), 'enhancement' => __('Enhancement of an existing system'), 'migration' => __('Migration')],
        'platform' => ['web' => __('Web'), 'mobile' => __('Mobile'), 'desktop' => __('Desktop'), 'web_mobile' => __('Web and mobile'), 'embedded' => __('Embedded'), 'other' => __('Other')],
        'ai_code_share' => ['0' => __('None (0%)'), '1_10' => '1–10%', '11_50' => '11–50%', '51_90' => '51–90%', '91_100' => '91–100%', 'unknown' => __('Not sure')],
        'ai_review_share' => ['low' => __('Low'), 'medium' => __('Medium'), 'high' => __('High'), 'unknown' => __('Not sure')],
        'effort_source' => ['timesheet' => __('Timesheet or time records'), 'reconstructed' => __('Reconstructed from records (e.g. commits, invoices)'), 'estimate' => __('Estimate from memory')],
        'phases_covered' => ['req' => __('Requirements'), 'design' => __('Design'), 'build' => __('Build'), 'test' => __('Testing'), 'deploy' => __('Deployment'), 'pm' => __('Project management')],
        'team_experience' => ['junior' => __('Junior (under 2 years)'), 'mixed' => __('Mixed'), 'senior' => __('Senior (over 5 years)')],
        'pricing_model' => ['fixed' => __('Fixed price'), 'time_material' => __('Time and materials'), 'retainer' => __('Retainer'), 'grant' => __('Grant-funded'), 'none' => __('None (no client)'), 'other' => __('Other')],
        'benefit_type' => ['time_saving' => __('Time saved'), 'revenue' => __('More revenue'), 'cost_reduction' => __('Lower costs'), 'compliance' => __('Compliance'), 'other' => __('Other')],
        'benefit_basis' => ['measured' => __('Measured'), 'client_estimate' => __('Client\'s estimate'), 'own_estimate' => __('My own estimate'), 'unknown' => __('Not sure')],
        'ip_owner' => ['client' => __('Client'), 'developer' => __('Developer'), 'shared' => __('Shared'), 'unclear' => __('Not clear')],
        'ai_ip_concern' => ['yes' => __('Yes'), 'no' => __('No'), 'unsure' => __('Not sure')],
    ];

    return $labels[$field][$value] ?? $value;
}
