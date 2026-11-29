<section class="admin-panel doctor-panel doctor-record" data-doctor-record aria-labelledby="record-heading">
    <div class="admin-panel-heading doctor-record-heading">
        <div><p class="eyebrow">PATIENT / VISIT RECORD</p><h2 id="record-heading">Clinical record</h2><p data-record-summary></p></div>
        <a class="button button-outline" href="queue.php">Back to queue</a>
    </div>

    <div class="doctor-empty-state" data-clinical-empty hidden>
        <h3>Select a visit from the consultation queue</h3>
        <p>Open a visit to review its patient record and clinical details.</p>
        <a class="button button-primary" href="queue.php">Open consultation queue</a>
    </div>

    <div data-clinical-content hidden>
        <div class="doctor-record-grid">
            <section class="doctor-record-card" aria-labelledby="patient-info-heading"><h3 id="patient-info-heading">Patient and visit</h3><dl class="doctor-details" data-patient-details></dl></section>
            <section class="doctor-record-card" aria-labelledby="nursing-heading"><h3 id="nursing-heading">Nursing assessment</h3><dl class="doctor-details" data-nursing-details></dl></section>
        </div>
        <section class="doctor-record-card doctor-wide-card" aria-labelledby="results-heading"><h3 id="results-heading">Tests and results</h3><div class="doctor-result-list" data-test-results></div></section>
        <section class="doctor-record-card doctor-wide-card" aria-labelledby="history-heading"><h3 id="history-heading">Previous visits and diagnoses</h3><div class="doctor-history-list" data-visit-history></div></section>
        <section class="doctor-record-card doctor-wide-card" aria-labelledby="current-records-heading"><h3 id="current-records-heading">Consultations and diagnoses for this visit</h3><div class="doctor-history-list" data-current-clinical-records></div></section>

        <form class="doctor-form" data-consultation-form>
            <div class="doctor-form-heading"><div><h3>Record consultation</h3><p>Clinical text is saved against this visit and your authenticated account.</p></div></div>
            <label><span>Presenting complaint <b aria-hidden="true">*</b></span><textarea name="presenting_complaint" rows="3" maxlength="5000" required></textarea></label>
            <div class="doctor-form-grid">
                <label><span>Clinical observations</span><textarea name="clinical_observations" rows="4" maxlength="10000"></textarea></label>
                <label><span>Examination findings</span><textarea name="examination_findings" rows="4" maxlength="10000"></textarea></label>
            </div>
            <label><span>Consultation notes</span><textarea name="notes" rows="3" maxlength="10000"></textarea></label>
            <button class="button button-primary" type="submit" data-consultation-submit>Save consultation</button>
        </form>

        <form class="doctor-form doctor-decision-form" data-diagnosis-form hidden>
            <input type="hidden" name="consultation_id">
            <div class="doctor-form-heading"><div><h3>Diagnosis and next step</h3><p>Choose the next workflow step. Earlier consultations, diagnoses and results are retained.</p></div></div>
            <label class="doctor-inline-field"><span>Was a diagnosis made?</span><select name="diagnosis_made" data-diagnosis-made required><option value="yes">Yes</option><option value="no">No</option></select></label>
            <label><span>Next step</span><select name="outcome" data-doctor-outcome required><option value="diagnosis">Diagnosis and treatment plan</option><option value="more_tests">Order more in-house tests</option><option value="specialist_referral">Refer to resident / locum specialist</option></select></label>
            <div class="doctor-outcome-group" data-diagnosis-fields>
                <label><span>Diagnosis description <b aria-hidden="true">*</b></span><textarea name="diagnosis_description" rows="2" maxlength="5000"></textarea></label>
                <label><span>Clinical findings</span><textarea name="clinical_findings" rows="3" maxlength="10000"></textarea></label>
                <label><span>Treatment plan <b aria-hidden="true">*</b></span><textarea name="treatment_plan" rows="3" maxlength="10000"></textarea></label>
                <label><span>Additional diagnosis notes</span><textarea name="diagnosis_notes" rows="2" maxlength="10000"></textarea></label>
                <label class="doctor-checkbox"><input type="checkbox" name="refer_for_therapy" value="yes" data-therapy-toggle><span>Refer for in-house therapy</span></label>
                <div class="doctor-form-grid" data-therapy-fields hidden><label><span>Therapy type <b aria-hidden="true">*</b></span><input type="text" name="therapy_type" maxlength="100"></label><label><span>Therapy referral reason <b aria-hidden="true">*</b></span><textarea name="therapy_reason" rows="2" maxlength="5000"></textarea></label></div>
                <div class="doctor-prescription"><div class="doctor-subheading"><div><h4>Prescription (optional)</h4><p>Creating a prescription routes the visit to pharmacy; this page does not dispense medicines.</p></div><button class="button button-outline button-small" type="button" data-add-prescription-item>Add medicine</button></div><div class="doctor-prescription-items" data-prescription-items></div></div>
            </div>
            <fieldset class="doctor-outcome-group doctor-test-options" data-test-fields hidden><legend>Approved in-house tests</legend><label><input type="checkbox" name="test_types[]" value="blood"> Blood</label><label><input type="checkbox" name="test_types[]" value="glucose"> Glucose</label><label><input type="checkbox" name="test_types[]" value="urine"> Urine</label><label><input type="checkbox" name="test_types[]" value="pregnancy"> Pregnancy</label><label><input type="checkbox" name="test_types[]" value="pap_smear"> Pap smear</label><label><input type="checkbox" name="test_types[]" value="x_ray"> X-ray</label><label><input type="checkbox" name="test_types[]" value="ecg"> ECG</label><p>New test orders are linked to this visit. A repeat test is recorded as a new order.</p></fieldset>
            <div class="doctor-outcome-group doctor-referral-fields" data-specialist-fields hidden><label><span>Resident or locum specialist <b aria-hidden="true">*</b></span><select name="specialist_user_id" data-specialist-options><option value="">Choose an active specialist</option></select></label><label><span>Referral reason <b aria-hidden="true">*</b></span><textarea name="referral_reason" rows="2" maxlength="5000"></textarea></label><label><span>Clinical summary</span><textarea name="clinical_summary" rows="3" maxlength="10000"></textarea></label></div>
            <div class="doctor-form-actions"><button class="button button-primary" type="submit" data-diagnosis-submit>Save decision</button><a class="button button-outline" href="queue.php">Back to queue</a></div>
        </form>
    </div>
</section>
