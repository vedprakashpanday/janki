<!-- Facebook & Instagram Comments & Bulk Reply Modal -->
<div class="modal fade" id="fbCommentsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow">
            <!-- Header -->
            <div class="modal-header bg-dark text-white py-2 px-3">
                <div class="overflow-hidden me-2">
                    <h6 class="modal-title mb-0 text-truncate" id="fbModalTitle">
                        <i class="fab fa-facebook text-info me-1"></i> Post Comments
                    </h6>
                    <div class="d-flex align-items-center gap-2 mt-1" style="font-size: 11.5px;">
                        <span class="badge bg-primary-subtle text-primary" id="fbModalLikes">
                            <i class="fas fa-thumbs-up me-1"></i> 0 Likes
                        </span>
                        <span class="badge bg-info-subtle text-dark" id="fbModalCount">
                            <i class="fas fa-comments me-1"></i> 0 Comments
                        </span>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <button type="button" class="btn btn-sm btn-outline-light" id="btnSyncFbComments"
                        title="Sync from Facebook & Instagram">
                        <i class="fas fa-sync-alt"></i><span class="d-none d-sm-inline ms-1">Sync Now</span>
                    </button>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
            </div>

            <!-- Bulk Reply Bar -->
            <div class="bg-light border-bottom p-2 px-3" id="bulkReplyBar">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="form-check m-0">
                        <input class="form-check-input" type="checkbox" id="chkSelectAllComments">
                        <label class="form-check-label small fw-semibold" for="chkSelectAllComments">
                            Select All (<span id="selectedCommentsCount">0</span>)
                        </label>
                    </div>
                    <small class="text-muted" style="font-size: 11px;">Select comments for common bulk reply</small>
                </div>

                <div class="input-group input-group-sm mt-2 d-none" id="bulkReplyInputWrap">
                    <input type="text" id="bulkReplyText" class="form-control"
                        placeholder="Type common reply for selected comments...">
                    <button class="btn btn-primary fw-semibold" type="button" id="btnSendBulkReply">
                        <i class="fas fa-paper-plane me-1"></i> Send Bulk
                    </button>
                </div>
            </div>

            <!-- Comments List -->
            <div class="modal-body p-2 p-md-3" id="fbCommentsList" style="background: #f8fafc; min-height: 220px;">
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-spinner fa-spin fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        (function() {
            let currentCommentPostId = null;

            function getFbModalInstance() {
                const el = document.getElementById('fbCommentsModal');
                return el ? bootstrap.Modal.getOrCreateInstance(el) : null;
            }

            function escHtml(t) {
                return $('<div>').text(t || '').html();
            }

            function pageBadge(key) {
                if (key === 'janki_villa') {
                    return '<span class="badge bg-warning-subtle text-dark border border-warning-subtle" style="font-size:10px;">Janki Villa</span>';
                }
                return '<span class="badge bg-secondary-subtle text-dark border" style="font-size:10px;">Amitabh Builders</span>';
            }

            function platformBadge(c) {
                const isIg = String(c.fb_comment_id || '').startsWith('ig_');
                if (isIg) {
                    return '<span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:10px;"><i class="fab fa-instagram me-1"></i>IG</span>';
                }
                return '<span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size:10px;"><i class="fab fa-facebook-f me-1"></i>FB</span>';
            }

            function replyStatusBadge(c) {
                if (c.reply_status === 'replied') {
                    return '<span class="badge bg-success-subtle text-success" style="font-size:10px;"><i class="fas fa-check me-1"></i>Replied</span>';
                }
                if (c.reply_status === 'queued') {
                    return '<span class="badge bg-info-subtle text-primary" style="font-size:10px;"><i class="fas fa-clock me-1"></i>Queued</span>';
                }
                if (c.reply_status === 'failed') {
                    return `<span class="badge bg-danger-subtle text-danger" style="font-size:10px;" title="${escHtml(c.reply_error)}"><i class="fas fa-exclamation-triangle me-1"></i>Failed</span>`;
                }
                return '';
            }

            function updateBulkBar() {
                const count = $('.chk-fb-comment:checked').length;
                $('#selectedCommentsCount').text(count);
                if (count > 0) {
                    $('#bulkReplyInputWrap').removeClass('d-none');
                } else {
                    $('#bulkReplyInputWrap').addClass('d-none');
                }
            }

            function fetchComments(sync = false) {
                if (!currentCommentPostId) return;
                $('#fbCommentsList').html(
                    '<div class="text-center py-5 text-muted"><i class="fas fa-spinner fa-spin fa-2x"></i></div>'
                );
                $('#chkSelectAllComments').prop('checked', false);
                updateBulkBar();

                $.get(`/api/v1/social-posts/${currentCommentPostId}/comments`, {
                    sync: sync ? 1 : 0
                }, function(res) {
                    const d = res.data || {};
                    const likesCount = d.fb_likes_count || 0;
                    const commentsCount = d.fb_comments_count || 0;

                    $('#fbModalLikes').html(
                        `<i class="fas fa-thumbs-up me-1"></i> ${likesCount} Likes`
                    );
                    $('#fbModalCount').html(
                        `<i class="fas fa-comments me-1"></i> ${commentsCount} Comments`
                    );

                    // Parent card par bhi live comment count update karein
                    $(`.btn-open-comments[data-id="${currentCommentPostId}"] span`).text(commentsCount);

                    const list = d.comments || [];
                    if (list.length === 0) {
                        $('#fbCommentsList').html(`
                            <div class="text-center py-5 text-muted">
                                <i class="far fa-comment-dots fa-2x mb-2 opacity-50 d-block"></i>
                                <div class="small">Abhi koi Facebook ya Instagram comment nahi mila.</div>
                                <button type="button" class="btn btn-sm btn-outline-primary mt-2" id="btnEmptySync">
                                    <i class="fas fa-sync-alt me-1"></i> Sync Now
                                </button>
                            </div>`);
                        return;
                    }

                    let html = '';
                    list.forEach(c => {
                        const timeStr = c.commented_at ? new Date(c.commented_at).toLocaleString(
                            'en-IN', {
                                day: '2-digit',
                                month: 'short',
                                hour: '2-digit',
                                minute: '2-digit'
                            }) : '';

                        html += `
                        <div class="card border-0 shadow-sm mb-2">
                            <div class="card-body p-2 p-md-3">
                                <div class="d-flex align-items-start gap-2">
                                    <input class="form-check-input mt-1 chk-fb-comment" type="checkbox" value="${c.id}">
                                    <div class="flex-grow-1 overflow-hidden">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
                                            <div>
                                                <strong class="text-dark" style="font-size:13px;">${escHtml(c.commenter_name || 'User')}</strong>
                                                <span class="ms-1">${platformBadge(c)}</span>
                                                <span class="ms-1">${pageBadge(c.page_key)}</span>
                                                <span class="ms-1">${replyStatusBadge(c)}</span>
                                            </div>
                                            <small class="text-muted" style="font-size:11px;">${timeStr}</small>
                                        </div>

                                        <div class="text-dark mb-2" style="font-size:13.5px; white-space:pre-line;">${escHtml(c.comment_text)}</div>

                                        ${c.reply_text ? `
                                            <div class="bg-light border-start border-3 border-success ps-2 py-1 mb-2 rounded-end" style="font-size:12px;">
                                                <div class="text-success fw-semibold">
                                                    <i class="fas fa-reply me-1"></i> Reply ${c.replied_by_name ? '(' + escHtml(c.replied_by_name) + ')' : ''}:
                                                </div>
                                                <div class="text-muted">${escHtml(c.reply_text)}</div>
                                            </div>` : ''}

                                        <!-- Individual Reply Toggle -->
                                        <div>
                                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none btn-toggle-single-reply" data-id="${c.id}" style="font-size:12px;">
                                                <i class="fas fa-reply me-1"></i> ${c.reply_text ? 'Reply Again' : 'Reply'}
                                            </button>
                                        </div>

                                        <div class="input-group input-group-sm mt-2 d-none single-reply-box" id="singleReplyBox_${c.id}">
                                            <input type="text" class="form-control single-reply-input" id="singleReplyInput_${c.id}" placeholder="Write reply to ${escHtml(c.commenter_name || 'user')}...">
                                            <button class="btn btn-dark btn-send-single-reply" type="button" data-id="${c.id}">
                                                <i class="fas fa-paper-plane"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>`;
                    });

                    $('#fbCommentsList').html(html);
                }).fail(function(xhr) {
                    $('#fbCommentsList').html(
                        `<div class="text-center text-danger py-4 small">${xhr.responseJSON?.message || 'Failed to load comments.'}</div>`
                    );
                });
            }

            function sendReply(commentIds, replyText, $btn) {
                if (!replyText || !replyText.trim()) {
                    Swal.fire('Empty Reply', 'Kripya reply text likhein.', 'warning');
                    return;
                }
                $btn.prop('disabled', true);
                $.post(`/api/v1/social-posts/${currentCommentPostId}/comments/reply`, {
                    comment_ids: commentIds,
                    reply_text: replyText.trim()
                }, function(res) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Queued!',
                        text: res.message,
                        timer: 2200,
                        showConfirmButton: false
                    });
                    $('#bulkReplyText').val('');
                    fetchComments(false);
                }).fail(function(xhr) {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Reply failed', 'error');
                }).always(function() {
                    $btn.prop('disabled', false);
                });
            }

            // Global function to open modal from any button or notification redirect
            window.openFbCommentsModal = function(postId, postTitle) {
                currentCommentPostId = postId;
                $('#fbModalTitle').html(
                    `<i class="fab fa-facebook text-info me-1"></i> ${escHtml(postTitle || ('Post #' + postId))}`
                );
                const modal = getFbModalInstance();
                if (modal) modal.show();
                fetchComments(true);
            };

            // Events
            $(document).on('click', '.btn-open-comments', function() {
                window.openFbCommentsModal($(this).data('id'), $(this).data('title'));
            });

            $(document).on('click', '#btnSyncFbComments, #btnEmptySync', function() {
                fetchComments(true);
            });

            $(document).on('change', '#chkSelectAllComments', function() {
                $('.chk-fb-comment').prop('checked', $(this).is(':checked'));
                updateBulkBar();
            });

            $(document).on('change', '.chk-fb-comment', updateBulkBar);

            $(document).on('click', '.btn-toggle-single-reply', function() {
                const id = $(this).data('id');
                $(`#singleReplyBox_${id}`).toggleClass('d-none');
                $(`#singleReplyInput_${id}`).focus();
            });

            $(document).on('click', '.btn-send-single-reply', function() {
                const id = $(this).data('id');
                const txt = $(`#singleReplyInput_${id}`).val();
                sendReply([id], txt, $(this));
            });

            $(document).on('click', '#btnSendBulkReply', function() {
                const ids = $('.chk-fb-comment:checked').map(function() {
                    return $(this).val();
                }).get();
                if (ids.length === 0) return;
                sendReply(ids, $('#bulkReplyText').val(), $(this));
            });
        })();
    </script>
@endpush