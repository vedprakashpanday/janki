@extends('layout.app')
@section('title', 'Social Post Approvals')

@section('content')
    <style>
        .appr-wrap {
            padding: 0 4px;
        }

        .appr-card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            transition: box-shadow 0.2s ease;
            overflow: hidden;
        }

        .appr-card:hover {
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.06);
        }

        .appr-thumb-strip {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding-bottom: 4px;
        }

        .appr-thumb-strip img,
        .appr-thumb-strip video {
            height: 92px;
            width: 92px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            flex-shrink: 0;
        }

        .appr-caption-box {
            background: #f8fafc;
            border-left: 3px solid #D69E2E;
            padding: 10px 12px;
            border-radius: 0 8px 8px 0;
            font-size: 13px;
            line-height: 1.55;
            white-space: pre-line;
            color: #2d3748;
        }

        .filter-pill-bar {
            display: flex;
            gap: 6px;
            overflow-x: auto;
            padding-bottom: 2px;
        }

        .filter-pill-bar .btn {
            white-space: nowrap;
            border-radius: 20px;
            font-size: 12px;
            padding: 4px 12px;
        }

        @media (max-width: 576px) {
            .appr-wrap {
                padding: 0;
            }

            .appr-card .card-body {
                padding: 12px !important;
            }

            .appr-action-btn {
                padding: 6px 10px !important;
                font-size: 13px !important;
            }
        }
    </style>

    <div class="container-fluid px-1 px-md-3 appr-wrap">
        <!-- Compact Header -->
        <div class="d-flex justify-content-between align-items-center mb-2 mb-md-3">
            <div>
                <h5 class="fw-bold mb-0"><i class="fas fa-check-double text-success me-2"></i>Social Post Approvals</h5>
                <small class="text-muted d-none d-sm-inline">Manage, edit & approve posts for Website, Facebook &
                    Instagram</small>
            </div>
            <button class="btn btn-sm btn-outline-secondary" id="btnRefreshAppr" title="Refresh">
                <i class="fas fa-sync-alt"></i><span class="d-none d-sm-inline ms-1">Refresh</span>
            </button>
        </div>

        <!-- Compact Search + Status Pills -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body p-2 p-md-3">
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-md-5">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white border-end-0"><i
                                    class="fas fa-search text-muted"></i></span>
                            <input type="text" id="apprSearch" class="form-control border-start-0 shadow-none"
                                placeholder="Search author, branch, title...">
                            <button class="btn btn-dark" id="btnFilterAppr"><i class="fas fa-arrow-right"></i></button>
                        </div>
                    </div>
                    <div class="col-12 col-md-7">
                        <div class="filter-pill-bar justify-content-md-end" id="statusPillGroup">
                            <button type="button" class="btn btn-dark status-pill" data-status="">All</button>
                            <button type="button" class="btn btn-outline-warning text-dark status-pill"
                                data-status="pending">Pending</button>
                            <button type="button" class="btn btn-outline-success status-pill"
                                data-status="approved">Approved</button>
                            <button type="button" class="btn btn-outline-danger status-pill"
                                data-status="rejected">Rejected</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Posts List -->
        <div class="row g-2 g-md-3" id="apprPostsContainer">
            <div class="col-12 text-center py-5 text-muted">
                <i class="fas fa-spinner fa-spin fa-2x"></i>
            </div>
        </div>

        <div class="d-flex justify-content-center mt-3" id="apprPagination"></div>
    </div>

    <!-- Approver Edit Modal -->
    <div class="modal fade" id="apprEditModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white py-2 px-3">
                    <h6 class="modal-title mb-0"><i class="fas fa-edit me-2"></i>Edit Post</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="apprEditForm" enctype="multipart/form-data">
                    <input type="hidden" id="apprEditId">
                    <div id="apprRemovedImagesContainer"></div>

                    <div class="modal-body p-3">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small mb-1">Title</label>
                            <input type="text" name="title" id="apprEditTitle" class="form-control form-control-sm">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small mb-1">Description <span
                                    class="text-danger">*</span></label>
                            <textarea name="description" id="apprEditDesc" rows="5" class="form-control form-control-sm" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small mb-1">Add More Photos / Videos (MP4)</label>
                            <input type="file" name="images[]" id="apprMediaInput" class="form-control form-control-sm"
                                accept="image/*,video/mp4,video/quicktime,video/webm" multiple>
                            <small class="text-muted" style="font-size:11px;">Multiple photos ya 1 video (max 50MB) select
                                kar sakte hain.</small>
                            <div id="apprMediaPreview" class="d-flex flex-wrap gap-2 mt-2"></div>
                        </div>
                        <div id="apprExistingImgsWrap" class="d-none">
                            <label class="form-label fw-semibold small text-muted mb-1">Current Photos / Videos (Click
                                &times; to remove)</label>
                            <div class="d-flex flex-wrap gap-2" id="apprExistingImgsList"></div>
                        </div>
                    </div>
                    <div class="modal-footer py-2 px-3">
                        <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-primary fw-semibold" id="btnApprSaveEdit">
                            <i class="fas fa-save me-1"></i> Save & Sync
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('shared.social_posts._comments_modal')
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            let curPage = 1;
            let activeStatus = ''; // Default: ALL
            let apprSelectedFiles = new DataTransfer();
            let perms = {
                edit: false,
                delete: false,
                appr: false,
                rej: false
            };
            const editModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('apprEditModal'));

            function esc(t) {
                return $('<div>').text(t || '').html();
            }

            function isVideoPath(path) {
                return /\.(mp4|mov|webm)$/i.test(path || '');
            }

            function resetApprMediaState() {
                apprSelectedFiles = new DataTransfer();
                $('#apprMediaInput').val('');
                $('#apprMediaPreview').empty();
                $('#apprRemovedImagesContainer').empty();
                $('#apprExistingImgsList').empty();
                $('#apprExistingImgsWrap').addClass('d-none');
            }

            function renderApprMediaPreview() {
                const $box = $('#apprMediaPreview');
                $box.empty();

                Array.from(apprSelectedFiles.files).forEach((file, idx) => {
                    const url = URL.createObjectURL(file);
                    const isVid = file.type.startsWith('video/');

                    const thumb = isVid ?
                        `<video src="${url}" style="width:92px; height:82px; object-fit:cover;" class="rounded border bg-dark" muted></video>
                           <span class="badge bg-dark position-absolute bottom-0 start-0 m-1" style="font-size:9px;"><i class="fas fa-video"></i></span>` :
                        `<img src="${url}" style="width:92px; height:82px; object-fit:cover;" class="rounded border">`;

                    $box.append(`
                        <div class="position-relative" style="width:92px; height:82px;">
                            ${thumb}
                            <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 p-0 btn-appr-remove-preview"
                                data-idx="${idx}" style="width:20px; height:20px; line-height:18px; border-radius:50%; transform:translate(30%,-30%); font-size:11px;" title="Remove">
                                &times;
                            </button>
                        </div>
                    `);
                });
            }

            function statusBadge(s) {
                if (s === 'approved')
                    return '<span class="badge bg-success"><i class="fas fa-check me-1"></i>Approved</span>';
                if (s === 'rejected')
                    return '<span class="badge bg-danger"><i class="fas fa-times me-1"></i>Rejected</span>';
                return '<span class="badge bg-warning text-dark"><i class="fas fa-clock me-1"></i>Pending</span>';
            }

            function syncBadge(p) {
                if (p.status !== 'approved') return '';
                if (p.social_sync_status === 'synced')
                    return '<span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1"><i class="fab fa-facebook me-1"></i><i class="fab fa-instagram"></i></span>';
                if (p.social_sync_status === 'failed')
                    return `<span class="badge bg-danger-subtle text-danger border border-danger-subtle ms-1" title="${esc(p.social_sync_error)}"><i class="fas fa-exclamation-triangle me-1"></i>Sync Err</span>`;
                return '<span class="badge bg-secondary-subtle text-secondary ms-1"><i class="fas fa-spinner fa-spin me-1"></i>Syncing</span>';
            }

            function loadApprovals(page = 1) {
                curPage = page;
                $('#apprPostsContainer').html(
                    '<div class="col-12 text-center py-5 text-muted"><i class="fas fa-spinner fa-spin fa-2x"></i></div>'
                );

                $.get('/api/v1/social-posts/approvals', {
                    page: page,
                    search: $('#apprSearch').val(),
                    status: activeStatus
                }, function(res) {
                    perms = res.permissions || perms;
                    const list = res.data.data || [];

                    if (list.length === 0) {
                        $('#apprPostsContainer').html(
                            '<div class="col-12 text-center py-5 text-muted"><i class="fas fa-inbox fa-2x mb-2 d-block opacity-50"></i>No posts found.</div>'
                        );
                        $('#apprPagination').html('');
                        return;
                    }

                    let html = '';
                    list.forEach(p => {
                        const imgs = Array.isArray(p.images) ? p.images : [];
                        let imgStrip = '';
                        if (imgs.length > 0) {
                            imgStrip = `<div class="appr-thumb-strip mb-2">` +
                                imgs.map(im => isVideoPath(im) ?
                                    `<a href="/${im}" target="_blank" class="position-relative d-inline-block flex-shrink-0">
                                           <video src="/${im}" class="bg-dark" muted></video>
                                           <span class="badge bg-dark position-absolute bottom-0 start-0 m-1" style="font-size:9px;"><i class="fas fa-video"></i></span>
                                       </a>` :
                                    `<a href="/${im}" target="_blank"><img src="/${im}" alt="img"></a>`
                                ).join('') +
                                `</div>`;
                        }

                        html += `
                        <div class="col-12 col-xl-6">
                            <div class="card appr-card bg-white h-100">
                                <div class="card-body p-3 d-flex flex-column">
                                    <!-- Top Meta -->
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <div class="overflow-hidden">
                                            <div class="fw-bold text-dark text-truncate" style="font-size:14px;">
                                                ${esc(p.author_name)}
                                            </div>
                                            <div class="text-muted" style="font-size:11.5px;">
                                                <i class="fas fa-code-branch me-1 text-warning"></i>${esc(p.branch_name || 'Head Office')}
                                                <span class="ms-2"><i class="far fa-clock me-1"></i>${new Date(p.created_at).toLocaleDateString('en-IN', { day:'2-digit', month:'short', hour:'2-digit', minute:'2-digit' })}</span>
                                            </div>
                                        </div>
                                        <div class="text-end flex-shrink-0">
                                            ${statusBadge(p.status)}${syncBadge(p)}
                                        </div>
                                    </div>

                                    ${p.title ? `<h6 class="fw-bold mb-2 text-dark" style="font-size:14.5px;">${esc(p.title)}</h6>` : ''}
                                    ${imgStrip}
                                    <div class="appr-caption-box mb-2 flex-grow-1">${esc(p.description)}</div>

                                    ${p.status === 'rejected' && p.rejection_reason ? `<div class="text-danger small mb-2"><strong>Reason:</strong> ${esc(p.rejection_reason)}</div>` : ''}

                                    <!-- Compact Icon Action Bar -->
                                    <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-auto">
                                        <small class="text-muted">#${p.id}</small>
                                        <div class="d-flex flex-wrap gap-1">
                                            ${p.status !== 'approved' && perms.appr ? `
                                                        <button class="btn btn-sm btn-success appr-action-btn btn-appr" data-id="${p.id}" title="Approve & Publish">
                                                            <i class="fas fa-check"></i><span class="d-none d-sm-inline ms-1">Approve</span>
                                                        </button>` : ''}
                                            ${p.status !== 'rejected' && perms.rej ? `
                                                        <button class="btn btn-sm btn-outline-danger appr-action-btn btn-rej" data-id="${p.id}" title="Reject">
                                                            <i class="fas fa-times"></i><span class="d-none d-sm-inline ms-1">Reject</span>
                                                        </button>` : ''}
                                            ${perms.edit ? `
                                                        <button class="btn btn-sm btn-outline-primary appr-action-btn btn-appr-edit" data-id="${p.id}" title="Edit">
                                                            <i class="fas fa-edit"></i><span class="d-none d-sm-inline ms-1">Edit</span>
                                                        </button>` : ''}
                                            ${perms.delete ? `
                                                        <button class="btn btn-sm btn-outline-dark appr-action-btn btn-appr-del" data-id="${p.id}" title="Delete">
                                                            <i class="fas fa-trash"></i><span class="d-none d-sm-inline ms-1">Delete</span>
                                                        </button>` : ''}
                                            ${p.status === 'approved' ? `
                                                        <button class="btn btn-sm btn-outline-info appr-action-btn btn-open-comments" data-id="${p.id}" data-title="${esc(p.title || 'Post #' + p.id)}" title="FB & IG Comments">
                                                            <i class="far fa-comments"></i><span class="ms-1">${p.fb_comments_count || 0}</span>
                                                        </button>
                                                        <a href="/blogs/${p.slug}" target="_blank" class="btn btn-sm btn-outline-secondary appr-action-btn" title="View Live Blog">
                                                            <i class="fas fa-external-link-alt"></i>
                                                        </a>` : ''}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>`;
                    });

                    $('#apprPostsContainer').html(html);
                    renderPagination(res.data);
                }).fail(function(xhr) {
                    $('#apprPostsContainer').html(
                        `<div class="col-12 text-center text-danger py-4">${xhr.responseJSON?.message || 'Access denied.'}</div>`
                    );
                });
            }

            function renderPagination(meta) {
                if (meta.last_page <= 1) {
                    $('#apprPagination').html('');
                    return;
                }
                let html = '<nav><ul class="pagination pagination-sm mb-0">';
                for (let i = 1; i <= meta.last_page; i++) {
                    html += `<li class="page-item ${i === meta.current_page ? 'active' : ''}">
                        <a class="page-link appr-page-link" href="#" data-page="${i}">${i}</a>
                    </li>`;
                }
                html += '</ul></nav>';
                $('#apprPagination').html(html);
            }

            // Status Pills Click
            $(document).on('click', '.status-pill', function() {
                activeStatus = $(this).data('status');
                $('.status-pill').removeClass('btn-dark btn-warning btn-success btn-danger text-white')
                    .addClass('btn-outline-secondary');
                $(this).removeClass('btn-outline-secondary').addClass('btn-dark text-white');
                loadApprovals(1);
            });

            $(document).on('click', '.appr-page-link', function(e) {
                e.preventDefault();
                loadApprovals($(this).data('page'));
            });
            $('#btnFilterAppr, #btnRefreshAppr').on('click', () => loadApprovals(1));
            $('#apprSearch').on('keypress', function(e) {
                if (e.key === 'Enter') loadApprovals(1);
            });

            // New Media Select & Remove in Edit Modal
            $('#apprMediaInput').on('change', function() {
                Array.from(this.files).forEach(file => apprSelectedFiles.items.add(file));
                this.files = apprSelectedFiles.files;
                renderApprMediaPreview();
            });

            $(document).on('click', '.btn-appr-remove-preview', function() {
                const removeIdx = $(this).data('idx');
                const dt = new DataTransfer();
                Array.from(apprSelectedFiles.files).forEach((file, i) => {
                    if (i !== removeIdx) dt.items.add(file);
                });
                apprSelectedFiles = dt;
                document.getElementById('apprMediaInput').files = apprSelectedFiles.files;
                renderApprMediaPreview();
            });

            // Remove Existing Saved Media in Edit Modal
            $(document).on('click', '.btn-appr-remove-existing', function() {
                const path = $(this).data('path');
                $('#apprRemovedImagesContainer').append(
                    `<input type="hidden" name="remove_images[]" value="${esc(path)}">`);
                $(this).closest('.appr-existing-item').remove();
                if ($('#apprExistingImgsList .appr-existing-item').length === 0) {
                    $('#apprExistingImgsWrap').addClass('d-none');
                }
            });

            // Approve
            $(document).on('click', '.btn-appr', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Approve & Publish?',
                    text: 'Website, Facebook aur Instagram par publish ho jayegi.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Approve'
                }).then(r => {
                    if (r.isConfirmed) {
                        $.post(`/api/v1/social-posts/${id}/approve`, function(res) {
                            Swal.fire('Published!', res.message, 'success');
                            loadApprovals(curPage);
                        }).fail(xhr => Swal.fire('Error', xhr.responseJSON?.message || 'Failed',
                            'error'));
                    }
                });
            });

            // Reject
            $(document).on('click', '.btn-rej', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Reject Post',
                    input: 'text',
                    inputPlaceholder: 'Rejection reason...',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Reject'
                }).then(r => {
                    if (r.isConfirmed) {
                        $.post(`/api/v1/social-posts/${id}/reject`, {
                            rejection_reason: r.value || 'Rejected by approver'
                        }, function(res) {
                            Swal.fire('Rejected', res.message, 'info');
                            loadApprovals(curPage);
                        }).fail(xhr => Swal.fire('Error', xhr.responseJSON?.message || 'Failed',
                            'error'));
                    }
                });
            });

            // Open Edit Modal
            $(document).on('click', '.btn-appr-edit', function() {
                const id = $(this).data('id');
                resetApprMediaState();

                $.get('/api/v1/social-posts/' + id, function(res) {
                    const p = res.data;
                    $('#apprEditId').val(p.id);
                    $('#apprEditTitle').val(p.title || '');
                    $('#apprEditDesc').val(p.description || '');

                    const imgs = Array.isArray(p.images) ? p.images : [];
                    if (imgs.length > 0) {
                        $('#apprExistingImgsList').html(imgs.map(im => {
                            const thumb = isVideoPath(im) ?
                                `<video src="/${im}" style="width:92px; height:82px; object-fit:cover;" class="rounded border bg-dark" muted></video>
                                   <span class="badge bg-dark position-absolute bottom-0 start-0 m-1" style="font-size:9px;"><i class="fas fa-video"></i></span>` :
                                `<img src="/${im}" style="width:92px; height:82px; object-fit:cover;" class="rounded border">`;

                            return `
                            <div class="position-relative appr-existing-item" style="width:92px; height:82px;">
                                ${thumb}
                                <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 p-0 btn-appr-remove-existing"
                                    data-path="${esc(im)}" style="width:20px; height:20px; line-height:18px; border-radius:50%; transform:translate(30%,-30%); font-size:11px;" title="Remove">
                                    &times;
                                </button>
                            </div>`;
                        }).join(''));
                        $('#apprExistingImgsWrap').removeClass('d-none');
                    }
                    editModal.show();
                });
            });

            // Submit Edit Form
            $('#apprEditForm').on('submit', function(e) {
                e.preventDefault();
                const id = $('#apprEditId').val();
                const fd = new FormData(this);

                fd.delete('images[]');
                Array.from(apprSelectedFiles.files).forEach(file => {
                    fd.append('images[]', file);
                });

                $('#btnApprSaveEdit').prop('disabled', true);
                $.ajax({
                    url: `/api/v1/social-posts/${id}/update`,
                    type: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        editModal.hide();
                        resetApprMediaState();
                        Swal.fire('Updated', res.message, 'success');
                        loadApprovals(curPage);
                    },
                    error: xhr => Swal.fire('Error', xhr.responseJSON?.message || 'Update failed',
                        'error'),
                    complete: () => $('#btnApprSaveEdit').prop('disabled', false)
                });
            });

            // Delete
            $(document).on('click', '.btn-appr-del', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Delete Post?',
                    text: 'Website aur Facebook dono se delete ho jayegi.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Delete'
                }).then(r => {
                    if (r.isConfirmed) {
                        $.ajax({
                            url: '/api/v1/social-posts/' + id,
                            type: 'DELETE',
                            success: res => {
                                Swal.fire('Deleted', res.message, 'success');
                                loadApprovals(curPage);
                            },
                            error: xhr => Swal.fire('Error', xhr.responseJSON?.message ||
                                'Delete failed', 'error')
                        });
                    }
                });
            });

            loadApprovals(1);

            // Notification click se aane par ?open_comments=ID auto-open karega
            const urlParams = new URLSearchParams(window.location.search);
            const autoOpenPostId = urlParams.get('open_comments');
            if (autoOpenPostId && typeof window.openFbCommentsModal === 'function') {
                setTimeout(() => window.openFbCommentsModal(autoOpenPostId, 'Post #' + autoOpenPostId), 400);
            }
        });
    </script>
@endpush
