<x-filament-panels::page>
    <x-image-cropper-modal />
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Product form with cropper initialized');
            
            initializeCropperForFileInputs();
        });

        function initializeCropperForFileInputs() {
            const formElement = document.querySelector('form[wire\\:submit]');
            if (!formElement) {
                console.warn('Form element not found');
                return;
            }

            const observer = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    mutation.addedNodes.forEach(function(node) {
                        if (node.nodeType === 1) {
                            checkForFileUploads(node);
                        }
                    });
                });
            });

            observer.observe(formElement, {
                childList: true,
                subtree: true
            });

            checkForFileUploads(formElement);
        }

        function checkForFileUploads(container) {
            const fileInputs = container.querySelectorAll('input[type="file"]');
            
            fileInputs.forEach(input => {
                if (input.dataset.cropperAttached) return;
                
                input.dataset.cropperAttached = 'true';
                
                input.addEventListener('change', function(e) {
                    handleFileUpload(e, input);
                });
            });
        }

        function handleFileUpload(event, inputElement) {
            const file = event.target.files[0];
            if (!file || !file.type.startsWith('image/')) {
                return;
            }

            const fieldName = getFieldName(inputElement);
            console.log('File uploaded, opening cropper for field:', fieldName);

            const reader = new FileReader();
            reader.onload = function(e) {
                window.dispatchEvent(new CustomEvent('open-cropper', {
                    detail: {
                        imageUrl: e.target.result,
                        fieldName: fieldName,
                        callback: function(cropData) {
                            handleCroppedImage(cropData, inputElement, fieldName);
                        }
                    }
                }));
            };
            reader.readAsDataURL(file);
        }

        function getFieldName(inputElement) {
            const wrapper = inputElement.closest('[data-field-wrapper]');
            if (wrapper) {
                return wrapper.getAttribute('data-field-wrapper');
            }
            
            const label = inputElement.closest('div').querySelector('label');
            if (label) {
                return label.textContent.trim();
            }
            
            return inputElement.name || 'unknown';
        }

        function handleCroppedImage(cropData, inputElement, fieldName) {
            console.log('Handling cropped image for field:', fieldName);
            
            const file = new File([cropData.blob], 'cropped-image.jpg', {
                type: 'image/jpeg',
                lastModified: Date.now()
            });

            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(file);
            inputElement.files = dataTransfer.files;

            inputElement.dispatchEvent(new Event('change', { bubbles: true }));
            
            const hiddenInput = document.getElementById('cropped-' + fieldName);
            if (hiddenInput) {
                hiddenInput.value = cropData.dataUrl;
            } else {
                const newHiddenInput = document.createElement('input');
                newHiddenInput.type = 'hidden';
                newHiddenInput.id = 'cropped-' + fieldName;
                newHiddenInput.name = 'cropped_' + fieldName;
                newHiddenInput.value = cropData.dataUrl;
                inputElement.parentElement.appendChild(newHiddenInput);
            }

            console.log('Cropped image set for:', fieldName);
        }

        if (typeof Livewire !== 'undefined') {
            Livewire.hook('message.processed', (message, component) => {
                initializeCropperForFileInputs();
            });
        }
    </script>
</x-filament-panels::page>

