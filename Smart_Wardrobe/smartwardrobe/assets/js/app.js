/**
 * SmartWardrobe AI - Main JavaScript
 * Handles AJAX interactions, animations, and UI logic
 * 
 * @package SmartWardrobe
 * @version 1.0.0
 */

// =====================================================
// Configuration
// =====================================================
const CONFIG = {
    API_BASE: '../api',
    ANIMATION_DURATION: 300,
    TOAST_DURATION: 4000,
    CSRF_HEADER: 'X-CSRF-Token'
};

// =====================================================
// Utility Functions
// =====================================================
const Utils = {
    /**
     * Generate unique ID
     */
    generateId() {
        return 'id_' + Math.random().toString(36).substr(2, 9);
    },

    /**
     * Format date
     */
    formatDate(date, format = 'medium') {
        const d = new Date(date);
        const options = {
            short: { month: 'short', day: 'numeric' },
            medium: { month: 'short', day: 'numeric', year: 'numeric' },
            long: { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' },
            time: { hour: '2-digit', minute: '2-digit' }
        };
        return d.toLocaleDateString('en-US', options[format] || options.medium);
    },

    /**
     * Get relative time
     */
    getRelativeTime(date) {
        const now = new Date();
        const d = new Date(date);
        const diff = Math.floor((now - d) / (1000 * 60 * 60 * 24));
        
        if (diff === 0) return 'Today';
        if (diff === 1) return 'Yesterday';
        if (diff < 7) return `${diff} days ago`;
        if (diff < 30) return `${Math.floor(diff / 7)} weeks ago`;
        if (diff < 365) return `${Math.floor(diff / 30)} months ago`;
        return `${Math.floor(diff / 365)} years ago`;
    },

    /**
     * Debounce function
     */
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    },

    /**
     * Escape HTML
     */
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
};

// =====================================================
// API Service
// =====================================================
const API = {
    /**
     * Get CSRF token
     */
    getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.content || 
               document.body.dataset.csrf ||
               localStorage.getItem('csrf_token');
    },

    /**
     * Make API request
     */
    async request(endpoint, options = {}) {
        const url = `${CONFIG.API_BASE}/${endpoint}`;
        const csrfToken = this.getCsrfToken();
        
        const defaultOptions = {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                [CONFIG.CSRF_HEADER]: csrfToken
            }
        };

        const finalOptions = { ...defaultOptions, ...options };
        
        // Handle form data
        if (finalOptions.body && typeof finalOptions.body === 'object') {
            const formData = new FormData();
            for (const key in finalOptions.body) {
                formData.append(key, finalOptions.body[key]);
            }
            finalOptions.body = new URLSearchParams(formData).toString();
        }

        try {
            const response = await fetch(url, finalOptions);
            
            // Get raw text first to prevent JSON parsing from crashing on PHP errors
            const text = await response.text();
            let data;
            
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('API returned non-JSON response:\n', text);
                throw new Error('Server returned an invalid response. Check console (F12) for the PHP error.');
            }
            
            if (!response.ok) {
                throw new Error(data.message || 'An error occurred');
            }
            
            return data;
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    },

    /**
     * Upload file
     */
    async uploadFile(endpoint, file, additionalData = {}) {
        const url = `${CONFIG.API_BASE}/${endpoint}`;
        const csrfToken = this.getCsrfToken();
        
        const formData = new FormData();
        formData.append('image', file);
        formData.append('csrf_token', csrfToken);
        
        for (const key in additionalData) {
            formData.append(key, additionalData[key]);
        }

        const response = await fetch(url, {
            method: 'POST',
            body: formData,
            headers: {
                [CONFIG.CSRF_HEADER]: csrfToken
            }
        });

        return response.json();
    },

    // Convenience methods
    get(endpoint, params = {}) {
        const query = new URLSearchParams(params).toString();
        return this.request(`${endpoint}?${query}`, { method: 'GET' });
    },

    post(endpoint, data = {}) {
        return this.request(endpoint, { method: 'POST', body: data });
    }
};

// =====================================================
// Toast Notifications
// =====================================================
const Toast = {
    container: null,

    init() {
        this.container = document.getElementById('toast-container') || this.createContainer();
    },

    createContainer() {
        const container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'toast-container';
        document.body.appendChild(container);
        return container;
    },

    show(options) {
        const { type = 'info', title, message, duration = CONFIG.TOAST_DURATION } = options;
        
        const icons = {
            success: '✓',
            error: '✕',
            warning: '⚠',
            info: 'ℹ'
        };

        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.innerHTML = `
            <div class="toast-icon">${icons[type]}</div>
            <div class="toast-content">
                <div class="toast-title">${Utils.escapeHtml(title)}</div>
                ${message ? `<div class="toast-message">${Utils.escapeHtml(message)}</div>` : ''}
            </div>
            <button class="toast-close" onclick="this.parentElement.remove()">✕</button>
        `;

        this.container.appendChild(toast);

        // Auto remove
        setTimeout(() => {
            toast.style.animation = 'slide-in 0.3s ease reverse';
            setTimeout(() => toast.remove(), 300);
        }, duration);

        return toast;
    },

    success(title, message) {
        return this.show({ type: 'success', title, message });
    },

    error(title, message) {
        return this.show({ type: 'error', title, message });
    },

    warning(title, message) {
        return this.show({ type: 'warning', title, message });
    },

    info(title, message) {
        return this.show({ type: 'info', title, message });
    }
};

// =====================================================
// Modal Manager
// =====================================================
const Modal = {
    activeModal: null,

    open(modalId) {
        const backdrop = document.getElementById(modalId);
        if (!backdrop) return;

        backdrop.classList.add('active');
        document.body.style.overflow = 'hidden';
        this.activeModal = backdrop;

        // Close on backdrop click
        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) this.close();
        });

        // Close on escape key
        document.addEventListener('keydown', this.handleEscape);
    },

    close() {
        if (!this.activeModal) return;

        this.activeModal.classList.remove('active');
        document.body.style.overflow = '';
        this.activeModal = null;
        document.removeEventListener('keydown', this.handleEscape);
    },

    handleEscape(e) {
        if (e.key === 'Escape') Modal.close();
    },

    confirm(options) {
        const { title, message, confirmText = 'Confirm', cancelText = 'Cancel', onConfirm } = options;
        
        const modalId = 'confirm-modal-' + Utils.generateId();
        const modal = document.createElement('div');
        modal.id = modalId;
        modal.className = 'modal-backdrop';
        modal.innerHTML = `
            <div class="modal">
                <div class="modal-header">
                    <h3 class="modal-title">${Utils.escapeHtml(title)}</h3>
                    <button class="modal-close" onclick="Modal.close()">✕</button>
                </div>
                <div class="modal-body">
                    <p>${Utils.escapeHtml(message)}</p>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" onclick="Modal.close()">${cancelText}</button>
                    <button class="btn btn-primary" id="confirm-btn">${confirmText}</button>
                </div>
            </div>
        `;

        document.body.appendChild(modal);
        
        document.getElementById('confirm-btn').addEventListener('click', () => {
            onConfirm?.();
            Modal.close();
        });

        this.open(modalId);
    }
};

// =====================================================
// Form Handler
// =====================================================
const FormHandler = {
    /**
     * Serialize form data
     */
    serialize(form) {
        const formData = new FormData(form);
        const data = {};
        for (const [key, value] of formData) {
            data[key] = value;
        }
        return data;
    },

    /**
     * Handle form submission
     */
    async handleSubmit(form, options = {}) {
        const { endpoint, onSuccess, onError, resetOnSuccess = true } = options;
        
        const submitBtn = form.querySelector('[type="submit"]');
        const originalText = submitBtn?.innerHTML;
        
        try {
            // Show loading state
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner"></span> Loading...';
            }

            // Clear previous errors
            form.querySelectorAll('.form-error').forEach(el => el.remove());
            form.querySelectorAll('.form-input.error').forEach(el => el.classList.remove('error'));

            const data = this.serialize(form);
            const result = await API.post(endpoint, data);

            if (result.success) {
                Toast.success(result.message || 'Success!');
                if (resetOnSuccess) form.reset();
                onSuccess?.(result);
            } else {
                throw new Error(result.message || 'Operation failed');
            }
        } catch (error) {
            Toast.error('Error', error.message);
            onError?.(error);
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        }
    },

    /**
     * Show field error
     */
    showFieldError(field, message) {
        const input = typeof field === 'string' ? document.querySelector(`[name="${field}"]`) : field;
        if (!input) return;

        input.classList.add('error');
        const errorEl = document.createElement('span');
        errorEl.className = 'form-error text-danger text-xs mt-1';
        errorEl.textContent = message;
        input.parentNode.appendChild(errorEl);
    }
};

// =====================================================
// Clothing Items Manager
// =====================================================
const WardrobeManager = {
    items: [],
    filters: {},

    async loadItems(filters = {}) {
        this.filters = filters;
        
        try {
            const result = await API.get('wardrobe.php?action=get_items', filters);
            this.items = result.data.items;
            return this.items;
        } catch (error) {
            Toast.error('Error', 'Failed to load wardrobe items');
            throw error;
        }
    },

    async addItem(formData, file) {
        try {
            let result;
            if (file) {
                result = await API.uploadFile('wardrobe.php?action=add_item', file, formData);
            } else {
                result = await API.post('wardrobe.php?action=add_item', formData);
            }
            
            if (result.success) {
                Toast.success('Success', 'Item added to your wardrobe!');
                return result;
            }
            throw new Error(result.message);
        } catch (error) {
            Toast.error('Error', error.message);
            throw error;
        }
    },

    async toggleFavorite(itemId) {
        try {
            const result = await API.post('wardrobe.php?action=toggle_favorite', { item_id: itemId });
            if (result.success) {
                Toast.success(result.data.favorite ? 'Added to favorites' : 'Removed from favorites');
                return result.data.favorite;
            }
        } catch (error) {
            Toast.error('Error', 'Failed to update favorite status');
        }
    },

    async markAsWorn(itemId) {
        try {
            const result = await API.post('wardrobe.php?action=mark_worn', { item_id: itemId });
            if (result.success) {
                Toast.success('Marked as worn today');
                return true;
            }
        } catch (error) {
            Toast.error('Error', 'Failed to mark item as worn');
        }
    },

    async deleteItem(itemId) {
        return new Promise((resolve) => {
            Modal.confirm({
                title: 'Delete Item',
                message: 'Are you sure you want to remove this item from your wardrobe?',
                confirmText: 'Delete',
                confirmClass: 'btn-danger',
                onConfirm: async () => {
                    try {
                        const result = await API.post('wardrobe.php?action=delete_item', { item_id: itemId });
                        if (result.success) {
                            Toast.success('Item deleted');
                            resolve(true);
                        }
                    } catch (error) {
                        Toast.error('Error', 'Failed to delete item');
                        resolve(false);
                    }
                }
            });
        });
    },

    renderItems(container, items = this.items) {
        if (!container) return;

        if (items.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">👔</div>
                    <h3 class="empty-state-title">Your wardrobe is empty</h3>
                    <p class="empty-state-text">Start adding items to build your digital wardrobe</p>
                    <button class="btn btn-primary" onclick="openAddItemModal()">Add First Item</button>
                </div>
            `;
            return;
        }

        container.innerHTML = items.map((item, index) => `
            <div class="clothing-card stagger-item" data-item-id="${item.item_id}" style="animation-delay: ${index * 0.05}s">
                <div class="clothing-card-image">
                    ${item.image_url ? `<img src="${item.image_url}" alt="${Utils.escapeHtml(item.item_name)}" loading="lazy">` : 
                      `<div style="display:flex;align-items:center;justify-content:center;height:100%;font-size:3rem">👔</div>`}
                    <div class="clothing-card-badges">
                        ${item.favorite_status ? '<span class="badge badge-favorite">❤️ Favorite</span>' : ''}
                        ${item.wear_count === 0 ? '<span class="badge badge-new">✨ New</span>' : ''}
                        ${item.days_since_worn === 0 ? '<span class="badge badge-worn-today">Worn Today</span>' : ''}
                        ${item.days_since_worn > 0 && item.days_since_worn <= 3 ? '<span class="badge badge-recent">Recent</span>' : ''}
                    </div>
                    <div class="clothing-card-actions">
                        <button class="btn btn-icon btn-secondary" onclick="WardrobeManager.toggleFavorite(${item.item_id})" title="Toggle Favorite">
                            ${item.favorite_status ? '❤️' : '🤍'}
                        </button>
                        <button class="btn btn-icon btn-secondary" onclick="openEditItemModal(${item.item_id})" title="Edit">✏️</button>
                        <button class="btn btn-icon btn-danger" onclick="WardrobeManager.deleteItem(${item.item_id})" title="Delete">🗑️</button>
                    </div>
                </div>
                <div class="clothing-card-body">
                    <div class="clothing-card-name">${Utils.escapeHtml(item.item_name)}</div>
                    <div class="clothing-card-meta">
                        <span class="clothing-card-category">📁 ${Utils.escapeHtml(item.category_name || '')}</span>
                        <span class="clothing-card-wear">🔄 ${item.wear_count} wears</span>
                    </div>
                </div>
                <div class="clothing-card-footer">
                    <span class="worn-indicator ${item.days_since_worn === 0 ? 'today' : item.days_since_worn <= 7 ? 'recent' : 'safe'}">
                        ${item.days_since_worn === 0 ? '🔴 Worn today' : 
                          item.days_since_worn <= 7 ? `🟡 ${item.days_since_worn} days ago` : 
                          item.last_worn_date ? `🟢 ${Utils.getRelativeTime(item.last_worn_date)}` : '🟢 Never worn'}
                    </span>
                    <button class="btn btn-sm btn-ghost" onclick="WardrobeManager.markAsWorn(${item.item_id})">Mark Worn</button>
                </div>
            </div>
        `).join('');
    }
};

// =====================================================
// Outfit Manager
// =====================================================
const OutfitManager = {
    outfits: [],

    async loadOutfits(filters = {}) {
        try {
            const result = await API.get('outfits.php?action=get_outfits', filters);
            this.outfits = result.data.outfits;
            return this.outfits;
        } catch (error) {
            Toast.error('Error', 'Failed to load outfits');
            throw error;
        }
    },

    async generateAI(options = {}) {
        try {
            Toast.info('Generating...', 'AI is creating your outfit');
            const result = await API.post('outfits.php?action=generate_ai', options);
            
            if (result.success) {
                Toast.success('Outfit Generated!', `Confidence: ${result.data.confidence_score}%`);
                return result.data;
            }
            throw new Error(result.message);
        } catch (error) {
            Toast.error('Error', error.message || 'Failed to generate outfit');
            throw error;
        }
    },

    async markAsWorn(outfitId, occasion = '') {
        try {
            const result = await API.post('outfits.php?action=mark_worn', { 
                outfit_id: outfitId, 
                occasion 
            });
            
            if (result.success) {
                if (result.data && result.data.warning) {
                    Toast.warning('Repetition Alert', result.data.warning);
                } else {
                    Toast.success('Success', 'Outfit marked as worn!'); // Fixed to show Title + Message
                }
                return true;
            }
        } catch (error) {
            Toast.error('Error', 'Failed to mark outfit as worn');
        }
    },

    async checkRepetition(outfitId) {
        try {
            const result = await API.get('outfits.php?action=check_repetition', { outfit_id: outfitId });
            return result.data.check;
        } catch (error) {
            return null;
        }
    },

    renderOutfits(container, outfits = this.outfits) {
        if (!container) return;

        if (outfits.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">🎨</div>
                    <h3 class="empty-state-title">No outfits yet</h3>
                    <p class="empty-state-text">Create your first outfit or let AI generate one for you</p>
                    <div class="flex gap-md justify-center">
                        <button class="btn btn-primary" onclick="openCreateOutfitModal()">Create Outfit</button>
                        <button class="btn btn-secondary" onclick="OutfitManager.generateAI()">✨ Generate AI Outfit</button>
                    </div>
                </div>
            `;
            return;
        }

        container.innerHTML = outfits.map((outfit, index) => `
            <div class="outfit-card slide-up" data-outfit-id="${outfit.outfit_id}" style="animation-delay: ${index * 0.1}s">
                <div class="outfit-card-header">
                    <div>
                        <div class="outfit-card-title">
                            ${Utils.escapeHtml(outfit.outfit_name)}
                            ${outfit.ai_generated ? '<span class="ai-badge">✨ AI Generated</span>' : ''}
                        </div>
                        <div class="outfit-card-meta">
                            <span>📅 ${Utils.formatDate(outfit.created_at, 'short')}</span>
                            <span>🎯 ${outfit.occasion}</span>
                            <span>🔄 ${outfit.wear_count} wears</span>
                        </div>
                    </div>
                    <div class="flex gap-sm">
                        <button class="btn btn-icon btn-ghost" onclick="OutfitManager.toggleFavorite(${outfit.outfit_id})">
                            ${outfit.favorite_status ? '❤️' : '🤍'}
                        </button>
                    </div>
                </div>
                <div class="outfit-card-items">
                    ${(outfit.items || []).map(item => `
                        <div class="outfit-item-thumb" title="${Utils.escapeHtml(item.item_name)}">
                            ${item.image_url ? 
                                `<img src="${item.image_url}" alt="${Utils.escapeHtml(item.item_name)}">` :
                                `<div style="display:flex;align-items:center;justify-content:center;height:100%">👔</div>`
                            }
                        </div>
                    `).join('')}
                </div>
                ${outfit.ai_generated ? `
                    <div class="ai-explanation">
                        <div class="ai-explanation-title">💡 Why this outfit?</div>
                        <div class="ai-explanation-text">${Utils.escapeHtml(outfit.ai_explanation || 'Great combination!')}</div>
                    </div>
                ` : ''}
                <div class="outfit-card-footer">
                    <div>
                        ${outfit.ai_confidence_score ? 
                            `<span class="confidence-score ${outfit.ai_confidence_score >= 80 ? 'high' : outfit.ai_confidence_score >= 60 ? 'medium' : 'low'}">
                                📊 ${outfit.ai_confidence_score}% confidence
                            </span>` : ''
                        }
                    </div>
                    <div class="flex gap-sm">
                        <button class="btn btn-sm btn-primary" onclick="OutfitManager.markAsWorn(${outfit.outfit_id})">
                            Mark as Worn
                        </button>
                    </div>
                </div>
            </div>
        `).join('');
    }
};

// =====================================================
// Image Upload Handler
// =====================================================
const ImageUpload = {
    init(dropZone, input, preview) {
        if (!dropZone) return;

        // Drag and drop
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('dragover');
        });

        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('dragover');
        });

        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('dragover');
            
            const file = e.dataTransfer.files[0];
            if (file && file.type.startsWith('image/')) {
                this.handleFile(file, preview);
                if (input) {
                    const dt = new DataTransfer();
                    dt.items.add(file);
                    input.files = dt.files;
                }
            }
        });

        // Click to upload
        dropZone.addEventListener('click', () => {
            input?.click();
        });

        // File input change
        input?.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                this.handleFile(file, preview);
            }
        });
    },

    handleFile(file, preview) {
        const reader = new FileReader();
        reader.onload = (e) => {
            if (preview) {
                preview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
                preview.classList.add('has-image');
            }
        };
        reader.readAsDataURL(file);
    }
};

// =====================================================
// Sidebar Controller
// =====================================================
const Sidebar = {
    init() {
        const toggle = document.querySelector('.sidebar-toggle');
        const sidebar = document.querySelector('.sidebar');
        
        toggle?.addEventListener('click', () => {
            sidebar?.classList.toggle('open');
        });

        // Close on outside click
        document.addEventListener('click', (e) => {
            if (sidebar?.classList.contains('open') && 
                !sidebar.contains(e.target) && 
                !toggle?.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        });
    }
};

// =====================================================
// Search & Filters
// =====================================================
const SearchFilter = {
    init(input, callback) {
        if (!input) return;

        const debouncedCallback = Utils.debounce(callback, 300);
        
        input.addEventListener('input', (e) => {
            debouncedCallback({ search: e.target.value });
        });
    }
};

// =====================================================
// Charts (using Chart.js)
// =====================================================
const Charts = {
    createPieChart(ctx, data, options = {}) {
        return new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: data.labels,
                datasets: [{
                    data: data.values,
                    backgroundColor: [
                        '#6366f1', '#8b5cf6', '#ec4899', '#10b981', 
                        '#f59e0b', '#3b82f6', '#ef4444', '#06b6d4'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: '#f5f5f5' }
                    }
                },
                ...options
            }
        });
    },

    createBarChart(ctx, data, options = {}) {
        return new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [{
                    label: data.label || 'Count',
                    data: data.values,
                    backgroundColor: '#6366f1',
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(255,255,255,0.1)' },
                        ticks: { color: '#f5f5f5' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#f5f5f5' }
                    }
                },
                ...options
            }
        });
    }
};

// =====================================================
// Initialize on DOM Ready
// =====================================================
document.addEventListener('DOMContentLoaded', () => {
    // Initialize components
    Toast.init();
    Sidebar.init();

    // Store CSRF token
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    if (csrfToken) {
        localStorage.setItem('csrf_token', csrfToken);
    }

    // Initialize image upload zones
    document.querySelectorAll('.upload-zone').forEach(zone => {
        const input = zone.querySelector('input[type="file"]');
        const preview = zone.querySelector('.upload-preview');
        ImageUpload.init(zone, input, preview);
    });

    // Initialize search inputs
    document.querySelectorAll('[data-search]').forEach(input => {
        const target = document.querySelector(input.dataset.search);
        if (target) {
            SearchFilter.init(input, (filters) => {
                // Reload items with filters
                WardrobeManager.loadItems(filters).then(items => {
                    WardrobeManager.renderItems(target, items);
                });
            });
        }
    });

    console.log('🚀 SmartWardrobe AI initialized');
});

// Export for global access
window.SmartWardrobe = {
    Utils,
    API,
    Toast,
    Modal,
    FormHandler,
    WardrobeManager,
    OutfitManager,
    ImageUpload,
    Charts
};