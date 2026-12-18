<div class="modal fade auth-terms-modal" id="termsModal" tabindex="-1" aria-labelledby="termsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold" id="termsModalLabel">
                    <i class="fas fa-file-contract text-warning me-2" aria-hidden="true"></i>Terms &amp; Conditions
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <h6 class="fw-bold text-warning mb-2">1. Acceptance of Terms</h6>
                <p>By creating an account on {{ config('app.name', 'TeachYou') }}, you agree to comply with and be bound by all applicable policies, guidelines, and security protocols.</p>

                <h6 class="fw-bold text-warning mb-2 mt-3">2. Account Responsibility &amp; Security</h6>
                <p>You are solely responsible for maintaining the confidentiality of your login credentials and for all activities that occur under your account.</p>

                <h6 class="fw-bold text-warning mb-2 mt-3">3. Data Privacy</h6>
                <p>We respect your privacy. Your personal information, encrypted data, and login telemetry will be processed in accordance with our data protection policies.</p>

                <h6 class="fw-bold text-warning mb-2 mt-3">4. Prohibited Activities</h6>
                <p>Any attempt to brute-force, reverse engineer, bypass authentication rate limits, or perform unauthorized administrative actions will lead to immediate account termination.</p>
            </div>

            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-primary px-4" data-bs-dismiss="modal" id="modalAcceptTermsBtn">
                    I Understand &amp; Agree
                </button>
            </div>
        </div>
    </div>
</div>