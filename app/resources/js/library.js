/**
 * Bibliothèque : sélection d'une vidéo côté navigateur.
 * - aperçu local immédiat (aucun envoi avant validation du formulaire) ;
 * - lecture de la durée depuis les métadonnées du fichier ;
 * - génération d'une miniature (image à ~10 % de la vidéo) si aucune n'existe encore.
 * Tout est fait dans le navigateur : pas besoin de ffmpeg sur le serveur.
 */
export function videoPicker({ maxBytes, hasThumbnail }) {
    return {
        previewUrl: null,
        thumbnailUrl: null,
        fileName: null,
        error: null,
        dragging: false,
        thumbnailGenerated: false,
        thumbnailChosen: false,
        removeThumbnail: false,

        drop(event) {
            const file = event.dataTransfer?.files?.[0];
            if (!file) {
                return;
            }
            const transfer = new DataTransfer();
            transfer.items.add(file);
            this.$refs.videoInput.files = transfer.files;
            this.pick(file);
        },

        pick(file) {
            this.error = null;
            if (!file) {
                return;
            }
            if (maxBytes > 0 && file.size > maxBytes) {
                this.error = `Fichier trop volumineux (${(file.size / 1024 ** 3).toFixed(2)} Go) pour la limite actuelle.`;
                this.$refs.videoInput.value = '';
                return;
            }

            this.fileName = file.name;
            if (this.previewUrl) {
                URL.revokeObjectURL(this.previewUrl);
            }
            this.previewUrl = URL.createObjectURL(file);
            this.readMetadata(this.previewUrl);
        },

        pickThumbnail(file) {
            if (!file) {
                return;
            }
            this.thumbnailChosen = true;
            this.thumbnailGenerated = false;
            this.removeThumbnail = false;
            this.thumbnailUrl = URL.createObjectURL(file);
        },

        readMetadata(url) {
            const probe = document.createElement('video');
            probe.preload = 'auto';
            probe.muted = true;
            probe.playsInline = true;
            probe.src = url;

            probe.addEventListener('loadedmetadata', () => {
                if (Number.isFinite(probe.duration)) {
                    this.$refs.duration.value = Math.round(probe.duration);
                }
                if (!hasThumbnail && !this.thumbnailChosen) {
                    probe.currentTime = Math.min(Math.max(probe.duration * 0.1, 0.5), probe.duration || 0);
                }
            }, { once: true });

            probe.addEventListener('seeked', () => this.captureFrame(probe), { once: true });
        },

        captureFrame(video) {
            try {
                const canvas = document.createElement('canvas');
                const scale = Math.min(1, 1280 / (video.videoWidth || 1280));
                canvas.width = Math.round((video.videoWidth || 1280) * scale);
                canvas.height = Math.round((video.videoHeight || 720) * scale);
                canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

                canvas.toBlob((blob) => {
                    if (!blob || this.thumbnailChosen) {
                        return;
                    }
                    const transfer = new DataTransfer();
                    transfer.items.add(new File([blob], 'miniature.jpg', { type: 'image/jpeg' }));
                    this.$refs.thumbnailInput.files = transfer.files;
                    this.thumbnailUrl = URL.createObjectURL(blob);
                    this.thumbnailGenerated = true;
                }, 'image/jpeg', 0.85);
            } catch {
                // Format non décodable par ce navigateur : la miniature restera à choisir manuellement.
            }
        },
    };
}

/** x-autosize : la zone de texte grandit avec son contenu. */
export function autosize(el) {
    const resize = () => {
        el.style.height = 'auto';
        el.style.height = `${el.scrollHeight + 2}px`;
    };
    el.addEventListener('input', resize);
    requestAnimationFrame(resize);
}
