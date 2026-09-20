@extends('layout.app')

@section('content')
<div class="container mt-4">
    <div class="card shadow-sm border-0 border-top border-primary border-4">
        <div class="card-header bg-white">
            <h5 class="mb-0 fw-bold text-primary"><i class="fas fa-envelope-open-text me-2"></i> Send Daily Reports via Email</h5>
        </div>
        <div class="card-body">
            
            @if(session('success'))
                <div class="alert alert-success fw-bold"><i class="fas fa-check-circle me-2"></i> {{ session('success') }}</div>
            @endif

            <form action="{{ route('admin.reports.send_email_now') }}" method="POST">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-muted small">Recipient Email Address (For Testing/Sending) *</label>
                        <input type="email" name="email_to" class="form-control" placeholder="e.g. ceo@company.com" required value="vedprakash@infoera.in">
                    </div>
                    <div class="col-md-6">
                        <button type="submit" class="btn btn-primary fw-bold px-4">
                            <i class="fas fa-paper-plane me-1"></i> Generate PDFs & Send Email
                        </button>
                    </div>
                </div>
                <div class="mt-3 small text-muted">
                    <i class="fas fa-info-circle text-info"></i> Clicking this button will instantly generate the summary text and attach individual PDFs for all active telecallers. This might take 10-20 seconds depending on the number of telecallers.
                </div>
            </form>

        </div>
    </div>
</div>
@endsection