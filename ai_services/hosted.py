"""Authenticated upload transport around the existing CLIP/rembg pipeline."""
import base64
import hmac
import os
import tempfile
import time
import logging
from flask import request, jsonify
from api_vector import app, model, clean_and_remove_background

app.config['MAX_CONTENT_LENGTH'] = 16 * 1024 * 1024

@app.before_request
def authenticate():
    if request.path == '/healthz':
        return None
    if os.environ.get('VISION_LOCAL_HTTP') == '1' and not os.environ.get('VISION_API_TOKEN'):
        return None
    token = os.environ.get('VISION_API_TOKEN', '')
    if not token or not hmac.compare_digest(request.headers.get('Authorization', ''), 'Bearer ' + token):
        return jsonify(status='error', message='Unauthorized'), 401

@app.get('/healthz')
def health():
    return jsonify(status='ok')

def scan_upload():
    upload = request.files.get('image')
    if upload is None:
        return jsonify(status='error', message='Image upload required'), 400
    with tempfile.TemporaryDirectory() as directory:
        started = time.monotonic()
        path = os.path.join(directory, 'image.jpg')
        upload.save(path)
        uploaded = time.monotonic()
        try:
            image = clean_and_remove_background(path)
            cleaned = time.monotonic()
            vector = model.encode(image).tolist()
            encoded = time.monotonic()
            with open(path, 'rb') as stream:
                processed = base64.b64encode(stream.read()).decode('ascii')
            app.logger.warning('vision timing upload_ms=%.0f rembg_ms=%.0f clip_ms=%.0f total_ms=%.0f',
                         (uploaded-started)*1000, (cleaned-uploaded)*1000,
                         (encoded-cleaned)*1000, (time.monotonic()-started)*1000)
            return jsonify(status='success', vector=vector, processed_image=processed)
        except Exception:
            return jsonify(status='error', message='Image processing failed'), 422

# Replace local-path endpoint only in hosted mode.
app.view_functions['scan_image'] = scan_upload
