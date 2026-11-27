<div>
    @if ($customer)
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0">🫙 Jar Management</h4>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">Per-customer empty jar balance: <strong>{{ $customer->pending_empty_jars }}</strong></p>
                
                <!-- Dispute Form -->
                @if (!$showDisputeForm)
                    <button class="btn btn-sm btn-outline" data-bs-toggle="collapse" href="#disputeForm" role="button">
                        <i class="fas fa-question-circle me-2"></i> Report Jar Count Dispute
                    </button>
                    
                    <div id="disputeForm" class="collapse mt-3">
                        <div class="p-3 border rounded">
                            <h6 class="small mb-3">Your jar count is wrong</h2>
                            <p class="text-muted small mb-3">I am currently holding {{ $customer->pending_empty_jars }} empty jar(s). I claim I have <input type="number" name="claimedCount" id="claimedCount" min="1" required value="{{ old('claimedCount', 3) }}"> empty jar(s).</p>
                            <button type="submit" class="btn btn-primary w-100 mt-2" wire:click="createDispute">Submit Dispute</button>
                        </div>
                    </div>
                @else
                    <div class="p-3 border rounded bg-warning">
                        <p class="mb-3">Dispute submitted. Vendor will review your claim shortly.</p>
                        <button class="btn btn-secondary w-100 mt-2" wire:click="showDisputeForm = false">Close</button>
                    </div>
                @endif
                
                <!-- Resolve Dispute Form (Vendor visible, but customer can see status) -->
                @if ($showDisputeForm)
                    <div class="mt-3">
                        <p class="text-muted small">Dispute #{{ $disputeId ?? '?' }}: {{ $claimedCount ?? '?' }} jars claimed</p>
                        @if (isset($newBalance))
                            <p class="mb-3">Your updated empty jar balance: <strong>{{ $newBalance }}</strong></p>
                        @endif
                        <button class="btn btn-link text-primary w-100" wire:click="showDisputeForm = false">Close</button>
                    </div>
                @endif
            </div>
        </div>
        
        <!-- Audit Form -->
        <div class="card mt-3">
            <div class="card-header">
                <h4 class="mb-0">📊 Monthly Jar Audit</h2>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">Physical count of empty jars at your location</p>
                <form wire:submit="submitAudit" class="row-2 g-2">
                    <div>
                        <label>Jars found: <input type="number" name="foundCount" min="0" required></label>
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary w-100">Record Audit</button>
                    </div>
                </form>
                @if (isset($found))
                    <div class="mt-3 p-3 bg-success text-white">
                        <strong>Audit Results:</strong> Found {{ $found }} jars (expected: {{ $expected }}), difference: {{ $difference > 0 ? '+' : '' }}{{ $difference }}, new balance: {{ $newBalance }}.
                    </div>
                @endif
            </div>
        </div>
        
        <!-- Deposit Settlement Form -->
        <div class="card mt-3">
            <div class="card-header">
                <h4 class="mb-0">💰 Deposit Settlement</h2>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">Settle jar security deposit</p>
                <div class="row-2">
                    <div>
                        <label>Cost per jar (₹): <input type="number" name="jarCost" min="1" value="{{ old('jarCost', 20) }}" required></label>
                    </div>
                    <div>
                        <label>
                            <input type="checkbox" name="chargeToDue" {{ $chargeToDue ? 'checked' : '' }}> Charge to my due balance
                        </label>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 mt-3">Settle Deposit</button>
            </div>
        </div>
    @else
        <p class="empty">No customer account found. <a href="{{ route('customer.portal', 'placeholder') }}">Go to portal</a></p>
    @endif
</div>
