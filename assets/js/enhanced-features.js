/**
 * Enhanced Features JavaScript
 * SupportOps Enhanced Features
 */

class SupportOpsEnhanced {
    constructor() {
        this.mediaRecorder = null;
        this.audioChunks = [];
        this.isRecording = false;
        this.recordingStartTime = null;
        this.recordingInterval = null;
        this.cameraStream = null;
        
        this.init();
    }
    
    init() {
        this.setupEventListeners();
        this.loadSettings();
        console.log('SupportOps Enhanced Features Loaded');
    }
    
    setupEventListeners() {
        // File input change handler
        document.addEventListener('change', (e) => {
            if (e.target.type === 'file') {
                this.handleFileSelect(e);
            }
        });
        
        // Button click handlers
        document.addEventListener('click', (e) => {
            if (e.target.closest('[onclick*="toggleRecording"]')) {
                e.preventDefault();
                this.toggleRecording();
            }
            
            if (e.target.closest('[onclick*="openCamera"]')) {
                e.preventDefault();
                this.openCamera();
            }
            
            if (e.target.closest('[onclick*="openAddClientModal"]')) {
                e.preventDefault();
                this.openAddClientModal();
            }
        });
        
        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => {
            // Ctrl+R for recording toggle
            if (e.ctrlKey && e.key === 'r') {
                e.preventDefault();
                this.toggleRecording();
            }
            
            // Escape to close modals
            if (e.key === 'Escape') {
                this.closeAllModals();
            }
        });
    }
    
    loadSettings() {
        // Load user preferences from localStorage
        this.settings = {
            enableAudio: localStorage.getItem('supportops_audio') !== 'false',
            enableCamera: localStorage.getItem('supportops_camera') !== 'false',
            autoSave: localStorage.getItem('supportops_autosave') === 'true',
            ...JSON.parse(localStorage.getItem('supportops_settings') || '{}')
        };
    }
    
    saveSettings() {
        localStorage.setItem('supportops_settings', JSON.stringify(this.settings));
        localStorage.setItem('supportops_audio', this.settings.enableAudio);
        localStorage.setItem('supportops_camera', this.settings.enableCamera);
        localStorage.setItem('supportops_autosave', this.settings.autoSave);
    }
    
    // Audio Recording Functions
    async toggleRecording() {
        if (!this.settings.enableAudio) {
            this.showNotification('التسجيل الصوتي معطل', 'error');
            return;
        }
        
        if (!this.isRecording) {
            await this.startRecording();
        } else {
            this.stopRecording();
        }
    }
    
    async startRecording() {
        try {
            this.audioChunks = [];
            const stream = await navigator.mediaDevices.getUserMedia({ 
                audio: {
                    echoCancellation: true,
                    noiseSuppression: true,
                    autoGainControl: true
                }
            });
            
            this.cameraStream = stream; // Store for later cleanup
            this.mediaRecorder = new MediaRecorder(stream, {
                mimeType: this.getBestAudioMimeType()
            });
            
            this.mediaRecorder.ondataavailable = (event) => {
                if (event.data.size > 0) {
                    this.audioChunks.push(event.data);
                }
            };
            
            this.mediaRecorder.onstop = () => {
                this.processRecording();
                this.cleanupStream();
            };
            
            this.mediaRecorder.start(1000); // Collect data every second
            this.isRecording = true;
            this.recordingStartTime = Date.now();
            
            this.updateRecordingUI(true);
            this.recordingInterval = setInterval(() => {
                this.updateRecordingTime();
            }, 1000);
            
            this.showNotification('بدأ التسجيل الصوتي', 'info');
            
        } catch (error) {
            console.error('Recording error:', error);
            this.showNotification('لا يمكن الوصول للميكروفون: ' + error.message, 'error');
        }
    }
    
    stopRecording() {
        if (this.mediaRecorder && this.isRecording) {
            this.mediaRecorder.stop();
            this.isRecording = false;
            
            clearInterval(this.recordingInterval);
            this.updateRecordingUI(false);
            
            this.showNotification('تم إيقاف التسجيل', 'info');
        }
    }
    
    processRecording() {
        if (this.audioChunks.length === 0) {
            this.showNotification('لم يتم تسجيل أي بيانات صوتية', 'warning');
            return;
        }
        
        const audioBlob = new Blob(this.audioChunks, { 
            type: this.getBestAudioMimeType() 
        });
        
        // Create file for form submission
        const audioFile = new File([audioBlob], `recording_${Date.now()}.webm`, { 
            type: audioBlob.type 
        });
        
        // Add to hidden input
        const audioInput = document.getElementById('audioRecordingInput');
        if (audioInput) {
            const dt = new DataTransfer();
            dt.items.add(audioFile);
            audioInput.files = dt.files;
        }
        
        // Show success notification
        this.showNotification('تم حفظ التسجيل الصوتي بنجاح!', 'success');
        
        // Update UI
        this.addToFileList({
            name: audioFile.name,
            size: audioFile.size,
            type: 'audio',
            duration: Math.floor((Date.now() - this.recordingStartTime) / 1000)
        });
    }
    
    getBestAudioMimeType() {
        const types = [
            'audio/webm;codecs=opus',
            'audio/webm',
            'audio/mp4',
            'audio/wav'
        ];
        
        for (let type of types) {
            if (MediaRecorder.isTypeSupported(type)) {
                return type;
            }
        }
        
        return 'audio/webm'; // fallback
    }
    
    cleanupStream() {
        if (this.cameraStream) {
            this.cameraStream.getTracks().forEach(track => track.stop());
            this.cameraStream = null;
        }
    }
    
    updateRecordingUI(isRecording) {
        const recordBtn = document.getElementById('recordBtn');
        const recordText = document.getElementById('recordText');
        const recordingStatus = document.getElementById('recordingStatus');
        
        if (recordBtn && recordText && recordingStatus) {
            if (isRecording) {
                recordBtn.className = 'flex items-center justify-center px-4 py-3 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors recording-animation';
                recordText.textContent = 'توقف';
                recordingStatus.classList.remove('hidden');
            } else {
                recordBtn.className = 'flex items-center justify-center px-4 py-3 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition-colors';
                recordText.textContent = 'تسجيل';
                recordingStatus.classList.add('hidden');
            }
        }
    }
    
    updateRecordingTime() {
        const elapsed = Date.now() - this.recordingStartTime;
        const seconds = Math.floor(elapsed / 1000);
        const minutes = Math.floor(seconds / 60);
        const remainingSeconds = seconds % 60;
        
        const timeElement = document.getElementById('recordingTime');
        if (timeElement) {
            timeElement.textContent = 
                `${minutes.toString().padStart(2, '0')}:${remainingSeconds.toString().padStart(2, '0')}`;
        }
    }
    
    // Camera Functions
    async openCamera() {
        if (!this.settings.enableCamera) {
            this.showNotification('التقاط الصور معطل', 'error');
            return;
        }
        
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ 
                video: { 
                    facingMode: 'environment', // Use rear camera on mobile
                    width: { ideal: 1280 },
                    height: { ideal: 720 }
                } 
            });
            
            this.cameraStream = stream;
            this.showCameraInterface(stream);
            
        } catch (error) {
            console.error('Camera error:', error);
            // Fallback to file input with camera capture
            this.openCameraFallback();
        }
    }
    
    showCameraInterface(stream) {
        // This would show a full camera interface
        // For now, we'll use the fallback method
        this.openCameraFallback();
    }
    
    openCameraFallback() {
        const input = document.createElement('input');
        input.type = 'file';
        input.accept = 'image/*';
        input.capture = 'environment';
        
        input.onchange = (event) => {
            const file = event.target.files[0];
            if (file) {
                this.handleFileSelect({ target: { files: [file], type: 'camera' } });
                this.showNotification('تم التقاط الصورة بنجاح!', 'success');
            }
        };
        
        input.click();
    }
    
    // File Handling Functions
    handleFileSelect(event) {
        const files = Array.from(event.target.files);
        files.forEach(file => {
            this.processFile(file, event.type || 'upload');
        });
    }
    
    processFile(file, source) {
        const fileInfo = {
            name: file.name,
            size: file.size,
            type: this.getFileCategory(file.type),
            source: source,
            lastModified: new Date(file.lastModified)
        };
        
        // Add to file list
        this.addToFileList(fileInfo);
        
        // Auto-process based on file type
        if (fileInfo.type === 'image' && source !== 'camera') {
            this.compressImage(file);
        }
        
        // Validate file
        this.validateFile(file);
    }
    
    addToFileList(fileInfo) {
        const fileList = document.getElementById('fileList');
        if (!fileList) return;
        
        const fileItem = document.createElement('div');
        fileItem.className = `flex items-center justify-between bg-gray-50 p-3 rounded-lg file-item ${fileInfo.type}-item`;
        
        const icon = this.getFileIcon(fileInfo.type);
        const sizeFormatted = this.formatFileSize(fileInfo.size);
        
        let extraInfo = '';
        if (fileInfo.type === 'audio' && fileInfo.duration) {
            extraInfo = `<div class="text-xs text-gray-500">المدة: ${this.formatDuration(fileInfo.duration)}</div>`;
        }
        
        fileItem.innerHTML = `
            <div class="flex items-center space-x-3 space-x-reverse">
                <i class="fas fa-${icon} text-gray-500"></i>
                <div>
                    <div class="text-sm font-medium text-gray-900">${fileInfo.name}</div>
                    <div class="text-xs text-gray-500">${sizeFormatted} ${extraInfo}</div>
                </div>
            </div>
            <button type="button" onclick="supportOps.removeFile('${fileInfo.name}')" class="text-red-600 hover:text-red-800">
                <i class="fas fa-times"></i>
            </button>
        `;
        
        fileList.appendChild(fileItem);
    }
    
    getFileCategory(mimeType) {
        if (mimeType.startsWith('image/')) return 'image';
        if (mimeType.startsWith('audio/')) return 'audio';
        if (mimeType.startsWith('video/')) return 'video';
        if (mimeType.includes('pdf') || mimeType.includes('document')) return 'document';
        return 'file';
    }
    
    getFileIcon(category) {
        const icons = {
            image: 'image',
            audio: 'microphone',
            video: 'video',
            document: 'file',
            file: 'file'
        };
        return icons[category] || 'file';
    }
    
    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
    
    formatDuration(seconds) {
        const mins = Math.floor(seconds / 60);
        const secs = seconds % 60;
        return `${mins}:${secs.toString().padStart(2, '0')}`;
    }
    
    compressImage(file) {
        // Basic image compression for mobile optimization
        if (file.size > 1024 * 1024) { // > 1MB
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');
            const img = new Image();
            
            img.onload = () => {
                const MAX_WIDTH = 1280;
                const MAX_HEIGHT = 720;
                
                let { width, height } = img;
                
                if (width > height) {
                    if (width > MAX_WIDTH) {
                        height = (height * MAX_WIDTH) / width;
                        width = MAX_WIDTH;
                    }
                } else {
                    if (height > MAX_HEIGHT) {
                        width = (width * MAX_HEIGHT) / height;
                        height = MAX_HEIGHT;
                    }
                }
                
                canvas.width = width;
                canvas.height = height;
                ctx.drawImage(img, 0, 0, width, height);
                
                canvas.toBlob((blob) => {
                    // Could replace the original file with compressed version
                    console.log('Image compressed:', file.size, '->', blob.size);
                }, 'image/jpeg', 0.8);
            };
            
            img.src = URL.createObjectURL(file);
        }
    }
    
    validateFile(file) {
        // File validation logic
        const maxSize = 10 * 1024 * 1024; // 10MB
        const allowedTypes = [
            'image/jpeg', 'image/png', 'image/gif', 'image/webp',
            'application/pdf', 'application/msword',
            'audio/mpeg', 'audio/wav', 'audio/webm',
            'video/mp4'
        ];
        
        if (file.size > maxSize) {
            this.showNotification(`الملف ${file.name} كبير جداً`, 'error');
            return false;
        }
        
        if (!allowedTypes.includes(file.type)) {
            this.showNotification(`نوع الملف ${file.name} غير مدعوم`, 'error');
            return false;
        }
        
        return true;
    }
    
    removeFile(fileName) {
        // Remove file from list
        const fileItems = document.querySelectorAll('#fileList .file-item');
        fileItems.forEach(item => {
            if (item.querySelector('.text-sm').textContent === fileName) {
                item.remove();
            }
        });
        
        this.showNotification(`تم حذف الملف ${fileName}`, 'info');
    }
    
    // Client Management Functions
    async addClient(clientData) {
        try {
            const formData = new FormData();
            Object.keys(clientData).forEach(key => {
                formData.append(key, clientData[key]);
            });
            formData.append('action', 'quick_add');
            
            const response = await fetch('add_client.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.addClientToSelect(result.client);
                this.closeAddClientModal();
                this.showNotification('تم إضافة العميل بنجاح!', 'success');
                return true;
            } else {
                this.showNotification(result.message || 'حدث خطأ أثناء إضافة العميل', 'error');
                return false;
            }
        } catch (error) {
            console.error('Error adding client:', error);
            this.showNotification('حدث خطأ أثناء إضافة العميل', 'error');
            return false;
        }
    }
    
    addClientToSelect(client) {
        const clientSelect = document.querySelector('select[name="client_id"]');
        if (clientSelect) {
            const option = document.createElement('option');
            option.value = client.id;
            option.textContent = client.name;
            option.selected = true;
            clientSelect.appendChild(option);
        }
    }
    
    openAddClientModal() {
        const modal = document.getElementById('addClientModal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.focus();
        }
    }
    
    closeAddClientModal() {
        const modal = document.getElementById('addClientModal');
        const form = document.getElementById('addClientForm');
        if (modal) modal.classList.add('hidden');
        if (form) form.reset();
    }
    
    closeAllModals() {
        const modals = document.querySelectorAll('.fixed.inset-0');
        modals.forEach(modal => {
            if (!modal.classList.contains('hidden')) {
                modal.classList.add('hidden');
            }
        });
    }
    
    // Notification System
    showNotification(message, type = 'success') {
        const colors = {
            success: 'bg-green-500',
            error: 'bg-red-500',
            warning: 'bg-yellow-500',
            info: 'bg-blue-500'
        };
        
        const icons = {
            success: 'check-circle',
            error: 'exclamation-circle',
            warning: 'exclamation-triangle',
            info: 'info-circle'
        };
        
        const notification = document.createElement('div');
        notification.className = `fixed top-4 right-4 ${colors[type]} text-white px-6 py-3 rounded-lg shadow-lg z-50 notification notification-${type}`;
        notification.innerHTML = `
            <div class="flex items-center">
                <i class="fas fa-${icons[type]} ml-2"></i>
                <span>${message}</span>
                <button onclick="this.parentElement.parentElement.remove()" class="mr-4 hover:opacity-75">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            notification.style.opacity = '0';
            setTimeout(() => notification.remove(), 300);
        }, 5000);
    }
    
    // Utility Functions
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
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.supportOps = new SupportOpsEnhanced();
});

// Export for global access
window.SupportOpsEnhanced = SupportOpsEnhanced;