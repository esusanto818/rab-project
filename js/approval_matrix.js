/**
 * js/approval_matrix.js
 * UI JavaScript untuk Approval Matrix
 */

(function() {
    'use strict';

    // Modal state
    var modalState = {
        isOpen: false,
        ruleId: 0,
        rule: null
    };

    // Initialize when DOM ready
    document.addEventListener('DOMContentLoaded', function() {
        initApprovalMatrix();
    });

    function initApprovalMatrix() {
        setupModalValidation();
    }

    function setupModalValidation() {
        var form = document.getElementById('approval-form');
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

    // Open modal for adding/editing rule
    window.openApprovalModal = function(ruleId) {
        modalState.ruleId = ruleId || 0;
        modalState.isOpen = true;

        if (ruleId) {
            // Load rule data via AJAX
            fetch('php-crud/approval_matrixCRD.php?task=read_one_rule&id=' + ruleId, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(function(response) { return response.json(); })
            .then(function(data) {
                if (data.success) {
                    fillRuleForm(data.data);
                }
            })
            .catch(function(error) {
                console.error('Error loading rule:', error);
            });
        } else {
            resetForm();
        }

        showApprovalModal();
    };

    // Fill edit form with rule data
    function fillRuleForm(rule) {
        setFieldValue('id', rule.id);
        setSelectValue('module_code', rule.module_code);
        setFieldValue('rule_name', rule.rule_name);
        setSelectValue('condition_type', rule.condition_type);
        setFieldValue('min_value', rule.min_value);
        setFieldValue('max_value', rule.max_value || '');
        setFieldValue('approver_level', rule.approver_level);
        setCheckboxChecked('allow_wa_approval', rule.allow_wa_approval);
        setCheckboxChecked('allow_desktop_approval', rule.allow_desktop_approval);
        setCheckboxChecked('is_active', rule.is_active);

        document.getElementById('approval-modal-title').textContent = 'Edit Aturan Approval';
    }

    // Reset form to default state
    function resetForm() {
        var form = document.getElementById('approval-form');
        if (form) {
            form.reset();
        }
        setFieldValue('id', 0);
        document.getElementById('approval-modal-title').textContent = 'Tambah Aturan Approval';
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
    function showApprovalModal() {
        var modal = document.getElementById('approval-modal');
        if (modal) {
            modal.style.display = 'block';
        }
    }

    // Close modal
    window.closeApprovalModal = function() {
        var modal = document.getElementById('approval-modal');
        if (modal) {
            modal.style.display = 'none';
        }
        modalState.isOpen = false;
        modalState.ruleId = 0;
        modalState.rule = null;
    };

    // Delete rule
    window.deleteRule = function(ruleId) {
        if (!confirm('Yakin ingin menghapus aturan ini? Tindakan ini tidak dapat dibatalkan.')) {
            return;
        }

        fetch('php-crud/approval_matrixCRD.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'task=delete_rule&id=' + ruleId
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(function(error) {
            console.error('Error:', error);
            alert('Terjadi kesalahan: ' + error.message);
        });
    };

    // Approve item from queue
    window.approveItem = function(queueId) {
        var note = prompt('Berikan catatan (opsional):', 'Disetujui');

        fetch('php-crud/approval_matrixCRD.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'task=approve&queue_id=' + queueId + '&note=' + encodeURIComponent(note || 'Disetujui')
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(function(error) {
            console.error('Error:', error);
            alert('Terjadi kesalahan: ' + error.message);
        });
    };

    // Reject item from queue
    window.rejectItem = function(queueId) {
        var note = prompt('Berikan alasan penolakan:', '');
        if (note === null) return;

        fetch('php-crud/approval_matrixCRD.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'task=reject&queue_id=' + queueId + '&note=' + encodeURIComponent(note)
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(function(error) {
            console.error('Error:', error);
            alert('Terjadi kesalahan: ' + error.message);
        });
    };

    // Export utilities
    window.approvalMatrix = {
        openModal: openApprovalModal,
        deleteRule: deleteRule,
        approveItem: approveItem,
        rejectItem: rejectItem,
        getState: function() { return modalState; },
        resetState: function() { modalState = { isOpen: false, ruleId: 0, rule: null }; }
    };

})();
