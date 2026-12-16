<?php
/*
  Privacy and the participant information sheet (docs/data-collection/CONSENT.md v0.2).
*/
require __DIR__ . '/includes/helpers.php';

$title = __('Privacy');
$breadcrumbs = [['title' => __('Home'), 'href' => 'index.php'], ['title' => $title]];
require __DIR__ . '/includes/layout-start.php';

$sections = [
    [__('Estimates'), [
        __('Estimates are calculated on this server and are not stored. To show your report, the last estimate you calculated is kept for a short time in a session file on the server, linked only to a random cookie in your browser. It is deleted automatically after a period of inactivity, and there is no page where anyone can view other people\'s estimates.'),
        __('"Save in this browser" keeps estimates in your own browser (local storage). They never leave your device unless you download the file and share it.'),
        __('No external services, trackers or advertising are used.'),
    ]],
    [__('Contributed projects'), [
        __('The aim is an open dataset of real Malaysian software projects, to calibrate the estimates. No such open dataset exists yet.'),
        __('We do not ask for your name, email, company, client or project name. Do not put them in the notes either.'),
        __('Answers are saved as files on the server, outside the public web folder, and only the maintainer can read them.'),
        __('Before anything is published, answers are anonymised: money and effort are rounded to two significant figures, and categories that are too rare are merged, so a project cannot be recognised.'),
        __('If you agree (a separate, optional tick), the anonymised answers are published as an open dataset under CC BY 4.0. Anyone may then use them with credit, and published copies cannot be fully recalled.'),
        __('Raw answers are deleted two years after the first dataset is published.'),
        __('To stop spam, the server keeps a scrambled code made from your IP address, never the address itself, for one day.'),
    ]],
    [__('Your choices'), [
        __('Taking part is voluntary. For students: it has nothing to do with marks or any course.'),
        __('You get a reference after sending. To correct or withdraw your answers before the dataset is published, give that reference to the maintainer.'),
        __('Share only what you are allowed to share. If a project is under a non-disclosure agreement, ask first or leave it out.'),
    ]],
];
?>

<?= page_header($title, __('What happens to your data. This is a personal open-source project, not an official study of a university or company.')) ?>

<?php foreach ($sections as [$heading, $paras]): ?>
    <section class="card">
        <div class="card-header"><h2 class="card-title"><?= e($heading) ?></h2></div>
        <div class="card-body sv-prose"><ul><?php foreach ($paras as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul></div>
    </section>
<?php endforeach; ?>

<section class="card">
    <div class="card-header"><h2 class="card-title"><?= e(__('Contact')) ?></h2></div>
    <dl class="details card-body">
        <dt><?= e(__('Maintainer')) ?></dt><dd><?= e(MAINTAINER_NAME) ?></dd>
        <dt><?= e(__('Project page')) ?></dt><dd><a href="<?= e(REPO_URL) ?>"><?= e(REPO_URL) ?></a></dd>
        <dt><?= e(__('Questions or withdrawal')) ?></dt><dd><a href="<?= e(REPO_URL) ?>/issues"><?= e(__('Open an issue')) ?></a> · <span class="muted"><?= e(__('give only your reference, no project details')) ?></span></dd>
    </dl>
</section>

<?php require __DIR__ . '/includes/layout-end.php'; ?>
