@extends('layout.app')
@section('title', 'My Posts')

@section('content')
    <div class="container-fluid px-1 px-md-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <h5 class="fw-bold mb-0"><i class="fas fa-pen-to-square text-warning me-2"></i>My Posts</h5>
                <small class="text-muted d-none d-sm-inline">Create posts for Website Blog, Facebook & Instagram. Approved
                    posts cannot be edited by author.</small>
            </div>
            <button class="btn btn-sm btn-primary fw-semibold" id="btnOpenCreatePost">
                <i class="fas fa-plus me-1"></i> Create New Post
            </button>
        </div>

        <!-- Filters -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body p-2 p-md-3">
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-md-5">
                        <input type="text" id="myPostSearch" class="form-control form-control-sm"
                            placeholder="Search by title or description...">
                    </div>
                    <div class="col-8 col-md-4">
                        <select id="myPostStatus" class="form-select form-select-sm">
                            <option value="">All Status</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved (Published)</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <div class="col-4 col-md-3">
                        <button class="btn btn-sm btn-dark w-100" id="btnFilterMyPosts">
                            <i class="fas fa-filter me-1"></i> Filter
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Posts Grid -->
        <div class="row g-2 g-md-3" id="myPostsContainer">
            <div class="col-12 text-center py-5 text-muted">
                <i class="fas fa-spinner fa-spin fa-2x mb-2"></i>
                <div>Loading your posts...</div>
            </div>
        </div>

        <!-- Pagination -->
        <div class="d-flex justify-content-center mt-4" id="myPostsPagination"></div>
    </div>

    <!-- Create / Edit Modal -->
    <div class="modal fade" id="socialPostModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white py-2 px-3">
                    <h6 class="modal-title mb-0" id="socialPostModalTitle">Create New Post</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="socialPostForm" enctype="multipart/form-data">
                    <input type="hidden" id="postIdField" value="">
                    <!-- Hidden container for removed existing media paths -->
                    <div id="removedImagesContainer"></div>

                    <div class="modal-body p-3">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small mb-1">Post Title <span
                                    class="text-muted">(Optional)</span></label>
                            <input type="text" name="title" id="postTitle" class="form-control form-control-sm"
                                placeholder="Enter catchy headline...">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small mb-1">Description <span
                                    class="text-danger">*</span></label>
                            <textarea name="description" id="postDescription" rows="5" class="form-control form-control-sm" required
                                placeholder="Write your post content here..."></textarea>
                            <div class="form-text" style="font-size:11px;">Note: "Posted By" & "Branch" signature
                                automatically attach ho jayega.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small mb-1">Add Photos / Videos (MP4)</label>
                            <input type="file" name="images[]" id="createMediaInput" class="form-control form-control-sm"
                                accept="image/*,video/mp4,video/quicktime,video/webm" multiple>
                            <small class="text-muted" style="font-size:11px;">Multiple photos ya 1 video (max 50MB) select
                                kar sakte hain.</small>
                            <!-- New Selected Files Preview -->
                            <div id="createMediaPreview" class="d-flex flex-wrap gap-2 mt-2"></div>
                        </div>

                        <!-- Existing Media Preview (Edit Mode) -->
                        <div id="existingImagesWrap" class="d-none mb-2">
                            <label class="form-label fw-semibold small text-muted mb-1">Current Photos / Videos (Click
                                &times; to remove)</label>
                            <div class="d-flex flex-wrap gap-2" id="existingImagesList"></div>
                        </div>
                    </div>
                    <div class="modal-footer py-2 px-3">
                        <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-primary fw-semibold" id="btnSavePost">
                            <i class="fas fa-paper-plane me-1"></i> Submit Post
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
            let currentPage = 1;
            let selectedMediaFiles = new DataTransfer();
            const postModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('socialPostModal'));

            function esc(t) {
                return $('<div>').text(t || '').html();
            }

            function isVideoPath(path) {
                return /\.(mp4|mov|webm)$/i.test(path || '');
            }

            function statusBadge(status) {
                if (status === 'approved')
                    return '<span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Approved</span>';
                if (status === 'rejected')
                    return '<span class="badge bg-danger"><i class="fas fa-times-circle me-1"></i>Rejected</span>';
                return '<span class="badge bg-warning text-dark"><i class="fas fa-clock me-1"></i>Pending</span>';
            }

            function resetMediaState() {
                selectedMediaFiles = new DataTransfer();
                $('#createMediaInput').val('');
                $('#createMediaPreview').empty();
                $('#removedImagesContainer').empty();
                $('#existingImagesList').empty();
                $('#existingImagesWrap').addClass('d-none');
            }

            function renderCreateMediaPreview() {
                const $box = $('#createMediaPreview');
                $box.empty();

                Array.from(selectedMediaFiles.files).forEach((file, idx) => {
                    const url = URL.createObjectURL(file);
                    const isVid = file.type.startsWith('video/');

                    const thumb = isVid ?
                        `<video src="${url}" style="width:92px; height:82px; object-fit:cover;" class="rounded border bg-dark" muted></video>
                           <span class="badge bg-dark position-absolute bottom-0 start-0 m-1" style="font-size:9px;"><i class="fas fa-video"></i></span>` :
                        `<img src="${url}" style="width:92px; height:82px; object-fit:cover;" class="rounded border">`;

                    $box.append(`
                        <div class="position-relative" style="width:92px; height:82px;">
                            ${thumb}
                            <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 p-0 btn-remove-preview"
                                data-idx="${idx}" style="width:20px; height:20px; line-height:18px; border-radius:50%; transform:translate(30%,-30%); font-size:11px;" title="Remove">
                                &times;
                            </button>
                        </div>
                    `);
                });
            }

            function loadMyPosts(page = 1) {
                currentPage = page;
                const search = $('#myPostSearch').val();
                const status = $('#myPostStatus').val();

                $('#myPostsContainer').html(
                    '<div class="col-12 text-center py-5 text-muted"><i class="fas fa-spinner fa-spin fa-2x"></i></div>'
                );

                $.get('/api/v1/social-posts/my-posts', {
                    page,
                    search,
                    status
                }, function(res) {
                    const list = res.data.data || [];
                    if (list.length === 0) {
                        $('#myPostsContainer').html(
                            '<div class="col-12 text-center py-5 text-muted"><i class="fas fa-inbox fa-2x mb-2 d-block opacity-50"></i>No posts found.</div>'
                        );
                        $('#myPostsPagination').html('');
                        return;
                    }

                    let html = '';
                    list.forEach(post => {
                        const imgs = Array.isArray(post.images) ? post.images : [];
                        const firstMedia = imgs.length > 0 ? '/' + imgs[0] : null;
                        const canEditDelete = post.status !== 'approved';

                        let mediaTop = '';
                        if (firstMedia) {
                            mediaTop = isVideoPath(firstMedia) ?
                                `<video src="${firstMedia}" class="card-img-top bg-dark" style="height:190px; object-fit:cover;" controls muted></video>` :
                                `<img src="${firstMedia}" class="card-img-top" style="height:190px; object-fit:cover;" alt="Post Media">`;
                        }

                        html += `
                        <div class="col-12 col-md-6 col-lg-4">
                            <div class="card border-0 shadow-sm h-100 d-flex flex-column">
                                ${mediaTop}
                                <div class="card-body p-3 flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        ${statusBadge(post.status)}
                                        <small class="text-muted">${new Date(post.created_at).toLocaleDateString('en-IN')}</small>
                                    </div>
                                    ${post.title ? `<h6 class="fw-bold mb-2">${esc(post.title)}</h6>` : ''}
                                    <p class="small text-secondary mb-2" style="white-space: pre-line;">${esc(post.description).substring(0, 180)}${post.description.length > 180 ? '...' : ''}</p>
                                    ${imgs.length > 1 ? `<span class="badge bg-light text-dark border">+${imgs.length - 1} more media</span>` : ''}
                                    ${post.status === 'rejected' && post.rejection_reason ? `
                                                <div class="alert alert-danger py-1 px-2 small mt-2 mb-0">
                                                    <strong>Reason:</strong> ${esc(post.rejection_reason)}
                                                </div>` : ''}
                                </div>
                                <div class="card-footer bg-white border-top d-flex justify-content-between align-items-center py-2 px-3">
                                    <small class="text-muted">#${post.id}</small>
                                    <div class="d-flex gap-1">
                                        ${post.status === 'approved' ? `
                                                    <button class="btn btn-sm btn-outline-info btn-open-comments" data-id="${post.id}" data-title="${esc(post.title || 'Post #' + post.id)}" title="FB & IG Comments">
                                                        <i class="far fa-comments"></i><span class="ms-1">${post.fb_comments_count || 0}</span>
                                                    </button>
                                                    <a href="/blogs/${post.slug}" target="_blank" class="btn btn-sm btn-outline-secondary" title="View Live Blog">
                                                        <i class="fas fa-external-link-alt"></i>
                                                    </a>` : ''}
                                        ${canEditDelete ? `
                                                    <button class="btn btn-sm btn-outline-warning btn-edit-post" data-id="${post.id}" title="Edit">
                                                        <i class="fas fa-edit"></i><span class="d-none d-sm-inline ms-1">Edit</span>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger btn-delete-post" data-id="${post.id}" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>` : ''}
                                    </div>
                                </div>
                            </div>
                        </div>`;
                    });

                    $('#myPostsContainer').html(html);
                    renderPagination(res.data);
                }).fail(function() {
                    $('#myPostsContainer').html(
                        '<div class="col-12 text-center text-danger py-4">Failed to load posts.</div>'
                    );
                });
            }

            function renderPagination(meta) {
                if (meta.last_page <= 1) {
                    $('#myPostsPagination').html('');
                    return;
                }
                let html = '<nav><ul class="pagination pagination-sm">';
                for (let i = 1; i <= meta.last_page; i++) {
                    html += `<li class="page-item ${i === meta.current_page ? 'active' : ''}">
                        <a class="page-link my-page-link" href="#" data-page="${i}">${i}</a>
                    </li>`;
                }
                html += '</ul></nav>';
                $('#myPostsPagination').html(html);
            }

            // Media Input Change
            $('#createMediaInput').on('change', function() {
                Array.from(this.files).forEach(file => selectedMediaFiles.items.add(file));
                this.files = selectedMediaFiles.files;
                renderCreateMediaPreview();
            });

            // Remove Newly Selected File
            $(document).on('click', '.btn-remove-preview', function() {
                const removeIdx = $(this).data('idx');
                const dt = new DataTransfer();
                Array.from(selectedMediaFiles.files).forEach((file, i) => {
                    if (i !== removeIdx) dt.items.add(file);
                });
                selectedMediaFiles = dt;
                document.getElementById('createMediaInput').files = selectedMediaFiles.files;
                renderCreateMediaPreview();
            });

            // Remove Existing Saved File (Edit Mode)
            $(document).on('click', '.btn-remove-existing', function() {
                const path = $(this).data('path');
                $('#removedImagesContainer').append(
                    `<input type="hidden" name="remove_images[]" value="${esc(path)}">`);
                $(this).closest('.existing-media-item').remove();
                if ($('#existingImagesList .existing-media-item').length === 0) {
                    $('#existingImagesWrap').addClass('d-none');
                }
            });

            $(document).on('click', '.my-page-link', function(e) {
                e.preventDefault();
                loadMyPosts($(this).data('page'));
            });

            $('#btnFilterMyPosts').on('click', () => loadMyPosts(1));
            $('#myPostSearch').on('keypress', function(e) {
                if (e.key === 'Enter') loadMyPosts(1);
            });

            // Open Create Modal
            $('#btnOpenCreatePost').on('click', function() {
                $('#socialPostForm')[0].reset();
                $('#postIdField').val('');
                $('#socialPostModalTitle').text('Create New Post');
                resetMediaState();
                postModal.show();
            });

            // Open Edit Modal
            $(document).on('click', '.btn-edit-post', function() {
                const id = $(this).data('id');
                resetMediaState();

                $.get('/api/v1/social-posts/' + id, function(res) {
                    const p = res.data;
                    $('#postIdField').val(p.id);
                    $('#postTitle').val(p.title || '');
                    $('#postDescription').val(p.description || '');
                    $('#socialPostModalTitle').text('Edit Post #' + p.id);

                    const imgs = Array.isArray(p.images) ? p.images : [];
                    if (imgs.length > 0) {
                        let imgHtml = '';
                        imgs.forEach(path => {
                            const thumb = isVideoPath(path) ?
                                `<video src="/${path}" style="width:92px; height:82px; object-fit:cover;" class="rounded border bg-dark" muted></video>
                                   <span class="badge bg-dark position-absolute bottom-0 start-0 m-1" style="font-size:9px;"><i class="fas fa-video"></i></span>` :
                                `<img src="/${path}" style="width:92px; height:82px; object-fit:cover;" class="rounded border">`;

                            imgHtml += `
                            <div class="position-relative existing-media-item" style="width:92px; height:82px;">
                                ${thumb}
                                <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 p-0 btn-remove-existing"
                                    data-path="${esc(path)}" style="width:20px; height:20px; line-height:18px; border-radius:50%; transform:translate(30%,-30%); font-size:11px;" title="Remove">
                                    &times;
                                </button>
                            </div>`;
                        });
                        $('#existingImagesList').html(imgHtml);
                        $('#existingImagesWrap').removeClass('d-none');
                    }
                    postModal.show();
                });
            });

            // Submit Create / Update
            $('#socialPostForm').on('submit', function(e) {
                e.preventDefault();
                const id = $('#postIdField').val();
                const url = id ? `/api/v1/social-posts/${id}/update` : '/api/v1/social-posts';
                const formData = new FormData(this);

                // Ensure exact selected files are sent
                formData.delete('images[]');
                Array.from(selectedMediaFiles.files).forEach(file => {
                    formData.append('images[]', file);
                });

                $('#btnSavePost').prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin me-1"></i> Saving...');

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        postModal.hide();
                        $('#socialPostForm')[0].reset();
                        resetMediaState();
                        Swal.fire('Success', res.message, 'success');
                        loadMyPosts(1);
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message || 'Something went wrong!',
                            'error');
                    },
                    complete: function() {
                        $('#btnSavePost').prop('disabled', false).html(
                            '<i class="fas fa-paper-plane me-1"></i> Submit Post');
                    }
                });
            });

            // Delete Post
            $(document).on('click', '.btn-delete-post', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Delete this post?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Yes, Delete'
                }).then((r) => {
                    if (r.isConfirmed) {
                        $.ajax({
                            url: '/api/v1/social-posts/' + id,
                            type: 'DELETE',
                            success: function(res) {
                                Swal.fire('Deleted', res.message, 'success');
                                loadMyPosts(currentPage);
                            },
                            error: function(xhr) {
                                Swal.fire('Error', xhr.responseJSON?.message ||
                                    'Delete failed', 'error');
                            }
                        });
                    }
                });
            });

            loadMyPosts(1);

            // Notification click se aane par ?open_comments=ID auto-open karega
            const urlParams = new URLSearchParams(window.location.search);
            const autoOpenPostId = urlParams.get('open_comments');
            if (autoOpenPostId && typeof window.openFbCommentsModal === 'function') {
                setTimeout(() => window.openFbCommentsModal(autoOpenPostId, 'Post #' + autoOpenPostId), 400);
            }
        });
    </script>
@endpush
