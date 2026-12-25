<?php
/*
  Translated labels for the contribution form: sections, fields and options
  (field names and option values come from src/Contribution/ContributionSchema.php).
*/

/**
 * "What does this mean?" panel: plain-language help that stays closed until opened.
 * $body is HTML built with help_p() and help_ul().
 */
function help_panel(string $body, string $summary = ''): string
{
    return '<details class="sv-help"><summary>' . icon('help') . ' ' . e($summary !== '' ? $summary : __('What does this mean?'))
        . '</summary><div class="sv-help-body">' . $body . '</div></details>';
}

function help_p(string ...$texts): string
{
    return implode('', array_map(fn (string $t): string => '<p>' . e($t) . '</p>', $texts));
}

function help_ul(string ...$items): string
{
    return '<ul>' . implode('', array_map(fn (string $t): string => '<li>' . e($t) . '</li>', $items)) . '</ul>';
}

/** What a quote may or may not cover: scope item => label (keys from src/Pricing/Scope.php). */
function scope_labels(): array
{
    return [
        'deployment' => __('Putting the system live (deployment)'),
        'training' => __('User training and manuals'),
        'uat' => __('Changes after user testing (UAT)'),
        'hosting' => __('Hosting, server and domain fees'),
        'licences' => __('Third-party licences and paid services'),
        'data_migration' => __('Moving data from an old system'),
        'content_entry' => __('Entering content or initial data'),
        'security_test' => __('Independent security testing'),
        'source_code' => __('Handing over the source code'),
        'maintenance' => __('Maintenance after the warranty'),
    ];
}

/** Extra costs outside the development hours: key => [label, hint] (keys from src/Estimation/CostEstimator.php). */
function extra_labels(): array
{
    return [
        'deployment' => [__('Deployment and security set-up (RM)'), __('Server or cloud set-up, security hardening, going live.')],
        'training' => [__('Training and documentation (RM)'), __('Training sessions, user manuals.')],
        'uat' => [__('Changes after user testing (RM)'), __('Rounds of changes after the client tries the system.')],
        'warranty' => [__('Warranty work (RM)'), __('Free bug fixing you expect to do after hand-over.')],
        'other' => [__('Other costs (RM)'), __('Anything else, e.g. travel or a paid service you cover.')],
    ];
}

/** Help shared by the estimate and contribution forms. */
function help_use_cases(): string
{
    return help_panel(
        help_p(__('Think of the system as a shop. Actors are who comes in; use cases are what they come to do. Count kinds of users, not people: 500 students are one actor, "Student".'),
            __('Example, a room booking system:'))
        . help_ul(__('Actors: Student and Admin (people using screens, so complex), and the e-mail service that sends confirmations (another system, so simple).'),
            __('Use cases: Log in (simple), Search for a free room (simple), Book a room (average), Approve or reject a booking (average), Monthly usage report with filters and export (complex).'))
        . help_p(__('A step is one exchange between the user and the system: the user does something and the system responds. "Book a room" might be: choose a date, see free rooms, pick one, fill in the purpose, confirm, get an e-mail. That is 6 steps, so average.'),
            __('Not sure about a level? Choose average. Being roughly right on the number of use cases matters more than the level of each.'))
    );
}

function help_function_points(): string
{
    return help_panel(
        help_p(__('Function points measure what a system does for its users, counted with formal rules. They are usually counted by a trained person. If nobody has counted them, go back and choose use cases.'),
            __('"Unadjusted" is the total before the optional adjustment for 14 general system characteristics. Most counts report this number.'),
            __('The five kinds of function, with examples from a room booking system:'))
        . help_ul(__('Internal logical files (ILF): groups of data the system keeps itself, e.g. rooms, bookings, users.'),
            __('External interface files (EIF): data it only reads from another system, e.g. the staff list from HR.'),
            __('External inputs (EI): forms or imports that add, change or delete data, e.g. the booking form.'),
            __('External outputs (EO): reports or messages with calculations, e.g. a monthly usage report.'),
            __('External inquiries (EQ): simple look-ups without calculations, e.g. searching for a free room.'))
        . help_p(__('Low, average and high depend on how many data fields and files each function involves, using the IFPUG tables. If unsure, count it as average.'))
    );
}

/** [intro, help panel HTML] for a section of the contribution form. */
function contribution_section_help(string $section): array
{
    return match ($section) {
        'context' => [__('Basic facts that let projects be compared. On their own they cannot identify a project, and rare combinations are merged before publishing.'), ''],
        'ai' => [__('How much of the code that was delivered came from AI tools, such as coding assistants or chatbots. Not how often you used them.'),
            help_panel(help_p(__('Count code as written by AI if an AI tool produced it and people only checked or adjusted it. Code you typed yourself after asking an AI for ideas counts as written by people.'),
                __('Example: AI produced most of the screens, and the team wrote the payment and report logic by hand. That might be about 51–90%.')))],
        'size_ucp' => [__('Fill in at least one of the three size sections. Use cases are the easiest: who uses the system (actors) and what they do with it.'), help_use_cases()],
        'size_fp' => [__('Only if someone made a formal function point count. Otherwise skip this section.'), help_function_points()],
        'size_proxy' => [__('Simple counts anyone can make by looking at the finished system.'),
            help_panel(help_p(__('Example, a room booking system with a room list, a booking form, a calendar, an approval page and a report page has 5 screens; it connects to an e-mail service and the HR staff list (2 integrations); and it has students, lecturers and admins (3 user roles).'),
                __('Lines of code are the lines a programmer wrote. scc is a free tool that counts them: run "scc" in the project folder and use the "Code" total, which already leaves out comments and blank lines.'),
                __('KLOC means thousands of lines: 12,500 lines is 12.5 KLOC. Count only the system\'s own code, not libraries downloaded from elsewhere.')))],
        'effort' => [__('Effort is the total working hours of everyone on the project, not how long it took on the calendar.'),
            help_panel(help_p(__('Person-hours add up the hours of every person. Example: 3 people working about 100 hours a month each on this project, for 4 months: 3 × 100 × 4 = 1,200 person-hours.'),
                __('No timesheets? A careful reconstruction from commits, invoices or your calendar is fine, and so is a guess from memory, as long as you say which it is. Saying how the figure was made is what keeps the data honest.'),
                __('Phases tell us what the hours include: requirements (finding out what is needed), design, build (programming), testing, deployment (putting it live) and project management.')))],
        'money' => [__('Leave empty anything you do not know or may not share. Cost is what building it cost you; price is what the client paid.'),
            help_panel(help_p(__('Cost includes salaries, tools, AI subscriptions and other spending on this project. For a freelancer, cost can be your hours times the rate you would pay yourself.'),
                __('Pricing models: fixed price is one agreed amount; time and materials is paid by the hours worked; a retainer is a regular monthly fee.'),
                __('Benefit is what the client gains each year from the system, in time or money, e.g. 10 staff each saving 30 minutes a day is about 1,200 hours a year. A rough figure, with its basis, is useful.')))],
        'quality' => [__('Last: who owns the code, and how sure you are of the numbers you gave.'),
            help_panel(help_p(__('IP (intellectual property) ownership decides who may change, reuse or sell the code. It is usually set in the contract. If the contract does not say, choose "Not clear".'),
                __('Your confidence matters: a project with a guessed effort figure is still useful, as long as we know it is a guess.')))],
        default => ['', ''],
    };
}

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
        'contributor_type' => [__('Who built the system?'), __('Your role in building it.')],
        'client_type' => [__('Who was the client?'), __('Choose "no client" for a student project.')],
        'domain' => [__('Sector'), __('The main sector the system serves.')],
        'project_type' => [__('Type of work'), __('New: built from scratch. Enhancement: added to an existing system. Migration: moved to new technology.')],
        'platform' => [__('Main platform'), __('Where users mainly use it.')],
        'year_end' => [__('Year finished'), __('The year it was handed over, e.g. 2025.')],
        'duration_months' => [__('Duration (months)'), __('From start to hand-over.')],
        'ai_code_share' => [__('Share of the final code written by AI tools'), __('Your best estimate.')],
        'ai_tools' => [__('AI tools used'), __('Kinds or names, separated by ";". Optional.')],
        'ai_cost_myr' => [__('AI subscription or token cost (RM)'), __('For this project only. Leave empty if none or unknown.')],
        'ai_review_share' => [__('Human effort spent reviewing and fixing AI code'), __('Low: AI code mostly worked as written. High: much time went into checking and fixing it.')],
        'actors_simple' => [__('Other systems that connect automatically'), __('Another system connected automatically, e.g. a payment gateway or SMS service.')],
        'actors_average' => [__('Other links (rare)'), __('Another system linked through files or an older connection, or a person using a command line. Rare.')],
        'actors_complex' => [__('Kinds of people using screens'), __('A kind of person using screens, e.g. student, admin, customer.')],
        'usecases_simple' => [__('Short tasks (3 steps or fewer)'), __('3 steps or fewer, e.g. log in, view a list.')],
        'usecases_average' => [__('Medium tasks (4 to 7 steps)'), __('4 to 7 steps, e.g. make a booking, update a profile.')],
        'usecases_complex' => [__('Long tasks (more than 7 steps)'), __('More than 7 steps, e.g. checkout with payment, a multi-level approval.')],
        'fp_ilf' => [__('Internal logical files (ILF)'), __('Data it keeps, e.g. bookings')],
        'fp_eif' => [__('External interface files (EIF)'), __('Data it reads from elsewhere')],
        'fp_ei' => [__('External inputs (EI)'), __('Forms that change data')],
        'fp_eo' => [__('External outputs (EO)'), __('Reports with calculations')],
        'fp_eq' => [__('External inquiries (EQ)'), __('Simple searches and look-ups')],
        'fp_unadjusted' => [__('Unadjusted function points (total)'), __('The total from the count, before adjustment.')],
        'screens' => [__('Unique screens or pages'), __('Each different page, not each visit. A list page and an edit page are two.')],
        'integrations' => [__('External systems integrated'), __('Other systems it connects to, e.g. payment gateway, SMS, the HR system.')],
        'user_roles' => [__('User roles'), __('Kinds of users with different access, e.g. student, lecturer and admin are 3.')],
        'kloc' => [__('Thousands of lines of code (KLOC)'), __('Without comments and blank lines, e.g. counted with scc.')],
        'effort_hours' => [__('Total effort (person-hours)'), __('All team members, for the phases ticked below.')],
        'effort_source' => [__('Where does the effort figure come from?'), __('A guess from memory is still useful; just say so here.')],
        'phases_covered' => [__('Phases included in the effort'), __('Tick the stages the effort figure includes.')],
        'team_size_peak' => [__('Largest team size at one time'), __('Most people working on it at the same time, including part-timers.')],
        'team_experience' => [__('Experience of most of the team'), __('Years of software work of most of the team.')],
        'rate_myr_hour' => [__('Average hourly rate (RM)'), __('Salary plus overhead, or the freelance rate.')],
        'cost_myr' => [__('Actual internal cost to build (RM)'), __('What building it cost you: salaries, tools, AI and other costs. Not the price.')],
        'price_quoted_myr' => [__('First quoted price (RM)'), __('The price in your first quotation, before negotiation.')],
        'price_final_myr' => [__('Final price paid by the client (RM)'), __('What the client actually paid. Leave empty if there was no client.')],
        'pricing_model' => [__('Pricing model'), __('How the client paid. See "What does this mean?" above.')],
        'maintenance_months' => [__('Months of support included in the price'), __('Support or warranty included, e.g. 3 months of free bug fixes.')],
        'benefit_type' => [__('Main benefits to the client'), __('What the client gains from the system.')],
        'benefit_myr_year' => [__('Estimated benefit to the client per year (RM)'), __('Time or money the client gains per year, if known. A rough figure is fine.')],
        'benefit_basis' => [__('Basis of the benefit estimate'), __('Measured: from real figures. Estimate: a reasoned guess.')],
        'ip_owner' => [__('Who owns the code (IP) under the contract?'), __('Who may change, reuse or sell the code.')],
        'ai_ip_concern' => [__('Was ownership of AI-generated code ever raised?'), __('Did anyone question who owns code written by AI?')],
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
