$(document).ready(function () {
    const $createForm = $('#createPostForm');
    const $editForm = $('#editPostForm');
    const $deleteButtons = $('.delete-post');
    const $errorContainer = $('<div class="fixed top-4 right-4 z-50 max-w-sm p-4 rounded-lg shadow-lg bg-red-100 text-red-700 hidden"></div>').appendTo('body');
    const $successContainer = $('<div class="fixed top-4 right-4 z-50 max-w-sm p-4 rounded-lg shadow-lg bg-green-100 text-green-700 hidden"></div>').appendTo('body');

    function showNotification($container, message) {
        $container.text(message).removeClass('hidden').fadeIn(300);
        setTimeout(() => $container.fadeOut(300, () => $container.addClass('hidden')), 3000);
    }

    // Create post
    if ($createForm.length) {
        $createForm.on('submit', function (e) {
            e.preventDefault();
            const title = $('input[name="title"]', this).val().trim();
            const content = $('textarea[name="content"]', this).val().trim();

            if (!title || !content) {
                showNotification($errorContainer, 'Title and content are required.');
                return;
            }

            $.ajax({
                url: '/posts/create',
                method: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                beforeSend: function () {
                    $createForm.find('button').prop('disabled', true).text('Creating...');
                },
                success: function (response) {
                    if (response.success) {
                        showNotification($successContainer, 'Post created! Redirecting...');
                        setTimeout(() => window.location.href = response.data.redirect || '/posts', 1000);
                    } else {
                        showNotification($errorContainer, response.message || 'Failed to create post.');
                    }
                },
                error: function (jqXHR) {
                    const errorMsg = jqXHR.responseJSON?.message || 'An error occurred while creating the post.';
                    showNotification($errorContainer, errorMsg);
                },
                complete: function () {
                    $createForm.find('button').prop('disabled', false).text('Create Post');
                }
            });
        });
    }

    // Update post
    if ($editForm.length) {
        $editForm.on('submit', function (e) {
            e.preventDefault();
            const id = $(this).data('id');
            const title = $('input[name="title"]', this).val().trim();
            const content = $('textarea[name="content"]', this).val().trim();

            if (!title || !content) {
                showNotification($errorContainer, 'Title and content are required.');
                return;
            }

            $.ajax({
                url: `/posts/${id}/edit`,
                method: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                beforeSend: function () {
                    $editForm.find('button').prop('disabled', true).text('Updating...');
                },
                success: function (response) {
                    if (response.success) {
                        showNotification($successContainer, 'Post updated! Redirecting...');
                        setTimeout(() => window.location.href = response.data.redirect || `/posts/${id}`, 1000);
                    } else {
                        showNotification($errorContainer, response.message || 'Failed to update post.');
                    }
                },
                error: function (jqXHR) {
                    const errorMsg = jqXHR.responseJSON?.message || 'An error occurred while updating the post.';
                    showNotification($errorContainer, errorMsg);
                },
                complete: function () {
                    $editForm.find('button').prop('disabled', false).text('Update Post');
                }
            });
        });
    }

    // Delete post
    if ($deleteButtons.length) {
        $deleteButtons.on('click', function () {
            const id = $(this).data('id');
            const csrfToken = $(this).attr('data-csrf');
            const $modal = $(`
                <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
                    <div class="bg-white rounded-lg shadow-card p-6 max-w-sm w-full">
                        <h3 class="text-xl font-heading font-semibold text-gray-800 mb-4">Confirm Deletion</h3>
                        <p class="text-gray-600 font-body mb-6">Are you sure you want to delete this post?</p>
                        <div class="flex justify-end space-x-4">
                            <button class="cancel-btn bg-gray-300 text-gray-800 px-4 py-2 rounded-lg hover:bg-gray-400 transition duration-200">Cancel</button>
                            <button class="confirm-btn bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition duration-200">Delete</button>
                        </div>
                    </div>
                </div>
            `).appendTo('body');

            $modal.find('.cancel-btn').one('click', function () {
                $modal.fadeOut(300, function () { $modal.remove(); });
            });

            $modal.find('.confirm-btn').one('click', function () {
                $.ajax({
                    url: `/posts/${id}/delete`,
                    method: 'POST',
                    data: { csrf_token: csrfToken },
                    dataType: 'json',
                    beforeSend: function () {
                        $modal.find('.confirm-btn').prop('disabled', true).text('Deleting...');
                    },
                    success: function (response) {
                        if (response.success) {
                            showNotification($successContainer, 'Post deleted! Redirecting...');
                            setTimeout(() => window.location.href = response.data.redirect || '/posts', 1000);
                        } else {
                            showNotification($errorContainer, response.message || 'Failed to delete post.');
                        }
                        $modal.fadeOut(300, function () { $modal.remove(); });
                    },
                    error: function (jqXHR) {
                        const errorMsg = jqXHR.responseJSON?.message || 'An error occurred while deleting the post.';
                        showNotification($errorContainer, errorMsg);
                        $modal.fadeOut(300, function () { $modal.remove(); });
                    }
                });
            });

            $modal.on('click', function (e) {
                if ($(e.target).is($modal)) {
                    $modal.fadeOut(300, function () { $modal.remove(); });
                }
            });
        });
    }
});