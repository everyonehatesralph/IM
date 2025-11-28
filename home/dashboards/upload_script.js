// Simple uploader with progress using XMLHttpRequest
document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('uploadForm');
  if (!form) return;

  const fileInput = document.getElementById('fileInput');
  const progressBar = document.getElementById('uploadProgress');
  const status = document.getElementById('uploadStatus');

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!fileInput.files.length) {
      status.textContent = 'Select a file to upload.';
      return;
    }

    const fd = new FormData();
    fd.append('file', fileInput.files[0]);

    const xhr = new XMLHttpRequest();
    xhr.open('POST', './upload.php', true);

    xhr.upload.addEventListener('progress', function (ev) {
      if (ev.lengthComputable && progressBar) {
        const pct = Math.round((ev.loaded / ev.total) * 100);
        progressBar.value = pct;
        progressBar.textContent = pct + '%';
      }
    });

    xhr.addEventListener('load', function () {
      progressBar.value = 0;
      try {
        const res = JSON.parse(xhr.responseText);
        if (res.ok) {
          status.textContent = 'Upload successful: ' + res.file.original_name;
          fileInput.value = '';
          // Optionally refresh file list or append the new file row
        } else {
          status.textContent = 'Upload failed: ' + (res.error || 'Unknown error');
        }
      } catch (err) {
        console.error('Parse error:', err, 'Response:', xhr.responseText);
        status.textContent = 'Server error: ' + xhr.status + ' ' + xhr.statusText;
      }
    });

    xhr.addEventListener('error', function () {
      status.textContent = 'Upload error';
      progressBar.value = 0;
    });

    status.textContent = 'Uploading...';
    xhr.send(fd);
  });
});
