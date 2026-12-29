<div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" id="rejectForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="rejectModalLabel">Reject this event?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">You are rejecting <strong id="rejectEventName"></strong>. It will be hidden from students and the organizer will see your reason.</p>
                <label for="rejection_reason" class="form-label">Reason <span class="text-danger">*</span></label>
                <textarea id="rejection_reason" name="rejection_reason" rows="4" class="form-control" minlength="5" maxlength="1000" required
                          placeholder="e.g. The venue is already booked at that time."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-x-circle me-1"></i>Reject event</button>
            </div>
        </form>
    </div>
</div>
