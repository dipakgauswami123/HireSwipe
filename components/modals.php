<!-- Reusable Confirmation Modal -->
<div class="modal fade" id="hsConfirmModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-4 border-0 shadow-lg">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold text-navy" id="hsConfirmTitle">Confirm Action</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-secondary" id="hsConfirmBody">Are you sure?</div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-danger rounded-3 fw-semibold" id="hsConfirmOk">Confirm</button>
      </div>
    </div>
  </div>
</div>

<!-- Reusable Match Celebration Modal -->
<div class="modal fade" id="hsMatchModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-4 border-0 shadow-lg text-center p-4">
      <div class="mb-3">
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-orange-soft text-orange" style="width:74px;height:74px;font-size:2rem;">
          <i class="bi bi-stars"></i>
        </span>
      </div>
      <h4 class="fw-bold text-navy mb-2">It's a Match!</h4>
      <p class="text-muted mb-4" id="hsMatchText">Both sides are interested! An interview room with a video call link has been created.</p>
      <div class="d-flex flex-column flex-sm-row gap-2 justify-content-center">
        <a href="<?= e(url('shared/interviews.php')) ?>" class="btn btn-orange px-4">
          <i class="bi bi-camera-video-fill me-1"></i> View Interview
        </a>
        <button type="button" class="btn btn-outline-navy px-4" data-bs-dismiss="modal">Keep Swiping</button>
      </div>
    </div>
  </div>
</div>
