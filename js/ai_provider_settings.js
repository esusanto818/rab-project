/**
 * js/ai_provider_settings.js
 * UI JavaScript untuk AI Provider Settings
 */

(function() {
    'use strict';

    // Modal state
    var modalState = {
        isOpen: false,
        providerId: 0,
        provider: null
    };

    // Initialize when DOM ready
    document.addEventListener('DOMContentLoaded', function() {
        initAiProviderSettings();
    });

    function initAiProviderSettings() {
        // Add event listeners
        setupModalEvents();
        setupFormValidation();
    }

    function setupModalEvents() {
        var modal = document.getElementById('provider-modal');
        if (modal) {
            // Close on outside click
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    closeProviderModal();
                }
            });

            // Close on ESC key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modalState.isOpen) {
                    closeProviderModal();
                }
            });
        }
    }

    function setupFormValidation() {
        var form = document.getElementById('ai-provider-form');
        if (!form) return;

        form.addEventListener('submit', function(e) {
            var requiredFields = form.querySelectorAll('[required]');
            var isValid = true;

            for (var i = 0; i < requiredFields.length; i++) {
                var field = requiredFields[i];
                if (!field.value.trim()) {
                    isValid = false;
                    field.classList.add('error');
                } else {
                    field.classList.remove('error');
                }
            }

            if (!isValid) {
                e.preventDefault();
                alert('Mohon lengkapi semua field yang wajib diisi.');
                return false;
            }

            return true;
        });
    }

    // Open modal for adding new provider
    window.openProviderModal = function(providerId) {
        modalState.providerId = providerId || 0;
        modalState.isOpen = true;

        if (providerId) {
            // Load provider data via AJAX
            fetch('php-crud/ai_provider_settingsCRD.php?task=get_one&id=' + providerId, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(handleResponse)
            .then(function(data) {
                if (data.success) {
                    var p = data.data;
                    fillEditForm(p);
                }
            })
            .catch(handleError);
        } else {
            resetForm();
        }

        showModal();
    };

    // Fill edit form with provider data
    function fillEditForm(provider) {
        setFieldValue('provider-id', provider.id);
        setSelectValue('provider_code', provider.provider_code);
        setFieldValue('provider_name', provider.provider_name);
        setFieldValue('base_url', provider.base_url);
        setFieldValue('default_model', provider.default_model);
        setFieldValue('vision_model', provider.vision_model || '');
        setFieldValue('temperature', provider.temperature || 0.3);
        setFieldValue('max_tokens', provider.max_tokens || 4096);
        setFieldValue('timeout_sec', provider.timeout_sec || 45);
        setCheckboxChecked('is_active', provider.is_active);

        document.getElementById('modal-title').textContent = 'Edit Provider';
    }

    // Reset form to default state
    function resetForm() {
        var form = document.getElementById('ai-provider-form');
        if (form) {
            form.reset();
        }
        setFieldValue('provider-id', 0);
        document.getElementById('modal-title').textContent = 'Tambah Provider';
    }

    // Set field value
    function setFieldValue(name, value) {
        var field = document.querySelector('[name="' + name + '"]');
        if (field) {
            field.value = value || '';
        }
    }

    // Set select value
    function setSelectValue(name, value) {
        var select = document.querySelector('select[name="' + name + '"]');
        if (select) {
            select.value = value || '';
        }
    }

    // Set checkbox checked
    function setCheckboxChecked(name, checked) {
        var checkbox = document.querySelector('input[name="' + name + '"]');
        if (checkbox) {
            checkbox.checked = !!checked;
        }
    }

    // Show modal
    function showModal() {
        var modal = document.getElementById('provider-modal');
        if (modal) {
            modal.style.display = 'block';
        }
    }

    // Close modal
    window.closeProviderModal = function() {
        var modal = document.getElementById('provider-modal');
        if (modal) {
            modal.style.display = 'none';
        }
        modalState.isOpen = false;
        modalState.providerId = 0;
        modalState.provider = null;
    };

    // Test connection to AI provider
    window.testConnection = function(providerId) {
        if (!confirm('Yakin ingin menguji koneksi ke provider ini?')) {
            return;
        }

        // Show loading state
        var btn = event.target.closest('button');
        if (btn) {
            btn.innerHTML = '<span class="material-icons">hourglass_top</span> Menguji...';
            btn.disabled = true;
        }

        fetch('php-crud/ai_provider_settingsCRD.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'task=test_connection&provider_id=' + providerId
        })
        .then(handleResponse)
        .then(function(data) {
            if (data.success) {
                alert('Koneksi OK: ' + data.message);
            } else {
                alert('Error: ' + (data.error || data.message));
            }
        })
        .catch(handleError)
        .finally(function() {
            if (btn) {
                btn.innerHTML = '<span class="material-icons">test_base</span>';
                btn.disabled = false;
            }
        });
    };

    // Handle fetch response
    function handleResponse(response) {
        return response.json().then(function(data) {
            return data;
        });
    }

    // Handle fetch error
    function handleError(error) {
        console.error('Error:', error);
        alert('Terjadi kesalahan: ' + error.message);
    }

    // Toggle provider active status
    window.toggleProviderActive = function(providerId, isActive) {
        fetch('php-crud/ai_provider_settingsCRD.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'task=toggle_active&provider_id=' + providerId + '&is_active=' + (isActive ? '1' : '0')
        })
        .then(handleResponse)
        .then(function(data) {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(handleError);
    };

    // Delete provider
    window.deleteProvider = function(providerId) {
        if (!confirm('Yakin ingin menghapus provider ini? Tindakan ini tidak dapat dibatalkan.')) {
            return;
        }

        fetch('php-crud/ai_provider_settingsCRD.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'task=delete&id=' + providerId
        })
        .then(handleResponse)
        .then(function(data) {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(handleError);
    };

    // Export utilities for global access
    window.aiProviderSettings = {
        openModal: openProviderModal,
        testConnection: testConnection,
        toggleActive: toggleProviderActive,
        deleteProvider: deleteProvider,
        getState: function() { return modalState; },
        resetState: function() { modalState = { isOpen: false, providerId: 0, provider: null }; }
    };

})();
