<section class="admin-panel doctor-panel" id="doctor-queue" aria-labelledby="queue-heading">
    <div class="admin-panel-heading">
        <div><h2 id="queue-heading">Consultation queue</h2><p>Only visits ready for doctor review are listed. Test visits need completed orders and a final result.</p></div>
        <label class="doctor-search"><span class="visually-hidden">Search doctor queue</span><input type="search" maxlength="100" placeholder="Search patient or number" data-doctor-search></label>
    </div>
    <div class="doctor-table-wrap">
        <table class="doctor-table">
            <thead><tr><th>Patient number</th><th>Patient</th><th>Visit</th><th>Date / time</th><th>Source</th><th>Status</th><th>Assessment / results</th><th>Action</th></tr></thead>
            <tbody data-queue-rows><tr><td class="table-message" colspan="8">Loading doctor queue…</td></tr></tbody>
        </table>
    </div>
</section>
