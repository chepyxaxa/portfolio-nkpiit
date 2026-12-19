let currentViewerImages = [];
let currentViewerIndex = 0;

function openImageViewer(image) {
    const gallery = image.closest('.project-gallery, .announcement-gallery');

    if (!gallery) return;

    currentViewerImages = Array.from(
        gallery.querySelectorAll('.gallery-image')
    );

    currentViewerIndex = currentViewerImages.indexOf(image);

    updateViewerImage();

    document.getElementById('image-viewer').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function updateViewerImage() {
    const viewer = document.getElementById('image-viewer');
    const picture = document.getElementById('image-viewer-picture');

    if (!currentViewerImages.length) return;

    picture.src = currentViewerImages[currentViewerIndex].src;

    const multiple = currentViewerImages.length > 1;

    viewer.querySelector('.image-viewer-prev').style.display =
        multiple ? 'flex' : 'none';

    viewer.querySelector('.image-viewer-next').style.display =
        multiple ? 'flex' : 'none';
}

function closeImageViewer(event) {
    if (
        event &&
        event.target !== document.getElementById('image-viewer')
    ) {
        return;
    }

    document.getElementById('image-viewer').classList.remove('active');
    document.body.style.overflow = '';
}

function changeViewerImage(direction, event) {
    if (event) event.stopPropagation();

    if (!currentViewerImages.length) return;

    currentViewerIndex =
        (currentViewerIndex + direction + currentViewerImages.length) %
        currentViewerImages.length;

    updateViewerImage();
}

document.addEventListener('keydown', function(event) {
    const viewer = document.getElementById('image-viewer');

    if (!viewer || !viewer.classList.contains('active')) return;

    if (event.key === 'Escape') {
        closeImageViewer();
    }

    if (event.key === 'ArrowRight') {
        changeViewerImage(1);
    }

    if (event.key === 'ArrowLeft') {
        changeViewerImage(-1);
    }
});