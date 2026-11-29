<section class="admin-stat-grid doctor-stat-grid" aria-label="Doctor workflow statistics">
    <article class="stat-card"><div class="stat-icon stat-icon-teal" aria-hidden="true">◷</div><p>Awaiting consultation</p><strong data-stat="awaiting_consultation">—</strong><span>Eligible patient visits</span></article>
    <article class="stat-card"><div class="stat-icon stat-icon-blue" aria-hidden="true">✓</div><p>Consultations today</p><strong data-stat="consultations_today">—</strong><span>General doctor records</span></article>
    <article class="stat-card"><div class="stat-icon stat-icon-amber" aria-hidden="true">⌕</div><p>Awaiting test results</p><strong data-stat="awaiting_test_results">—</strong><span>Visits in testing workflow</span></article>
    <article class="stat-card"><div class="stat-icon stat-icon-violet" aria-hidden="true">＋</div><p>Further investigations</p><strong data-stat="further_investigations">—</strong><span>Visits awaiting tests</span></article>
    <article class="stat-card"><div class="stat-icon stat-icon-blue" aria-hidden="true">↗</div><p>Specialist referrals</p><strong data-stat="specialist_referrals">—</strong><span>Pending referrals</span></article>
    <article class="stat-card"><div class="stat-icon stat-icon-teal" aria-hidden="true">✚</div><p>Patients with completed diagnoses</p><strong data-stat="patients_with_diagnosis">—</strong><span>Visits with a recorded diagnosis</span></article>
</section>

<section class="admin-panel doctor-panel" aria-labelledby="next-queue-heading">
    <div class="admin-panel-heading">
        <div><h2 id="next-queue-heading">Next in queue</h2><p>The first visits currently ready for doctor review.</p></div>
        <a class="button button-outline" href="queue.php">Open consultation queue</a>
    </div>
    <div class="doctor-table-wrap">
        <table class="doctor-table">
            <thead><tr><th>Patient number</th><th>Patient</th><th>Visit</th><th>Status</th><th>Action</th></tr></thead>
            <tbody data-overview-next-queue><tr><td class="table-message" colspan="5">Loading consultation queue…</td></tr></tbody>
        </table>
    </div>
</section>
