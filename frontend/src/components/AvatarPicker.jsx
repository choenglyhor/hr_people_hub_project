import { useEffect, useRef, useState } from "react";
import { createPortal } from "react-dom";
import { backendAssetUrl } from "../api/client.js";

export function UserAvatar({ name, src, className = "" }) {
    const initial = (name || "U").trim().slice(0, 1).toUpperCase();
    const avatarSrc = backendAssetUrl(src);
    return (
        <div
            className={`avatar ${className} ${avatarSrc ? "avatar-has-photo" : ""}`}
            aria-label={`${name || "User"} profile photo`}
        >
            {avatarSrc && <img src={avatarSrc} alt="" />}
            <span>{initial}</span>
        </div>
    );
}
export default function AvatarPicker({ onUpload, compact = false }) {
    const inputRef = useRef(null);
    const [preview, setPreview] = useState("");
    const [image, setImage] = useState(null);
    const [zoom, setZoom] = useState(1);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");

    useEffect(
        () => () => {
            if (preview) URL.revokeObjectURL(preview);
        },
        [preview],
    );

    function selectImage(event) {
        const file = event.target.files?.[0];
        event.target.value = "";
        setError("");
        if (!file) return;
        if (!file.type.startsWith("image/")) {
            setError("Choose an image file.");
            return;
        }
        if (file.size > 10 * 1024 * 1024) {
            setError("Choose an image smaller than 10 MB.");
            return;
        }

        const url = URL.createObjectURL(file);
        const selectedImage = new Image();
        selectedImage.onload = () => {
            setImage(selectedImage);
            setPreview(url);
            setZoom(1);
        };
        selectedImage.onerror = () => {
            URL.revokeObjectURL(url);
            setError("This image could not be opened.");
        };
        selectedImage.src = url;
    }

    async function uploadCroppedImage() {
        if (!image) return;
        setBusy(true);
        setError("");
        try {
            const side =
                Math.min(image.naturalWidth, image.naturalHeight) / zoom;
            const canvas = document.createElement("canvas");
            canvas.width = 384;
            canvas.height = 384;
            const context = canvas.getContext("2d");
            context.drawImage(
                image,
                (image.naturalWidth - side) / 2,
                (image.naturalHeight - side) / 2,
                side,
                side,
                0,
                0,
                canvas.width,
                canvas.height,
            );
            const cropped = await new Promise((resolve, reject) =>
                canvas.toBlob(
                    (blob) =>
                        blob
                            ? resolve(blob)
                            : reject(
                                  new Error("The image could not be cropped."),
                              ),
                    "image/jpeg",
                    0.88,
                ),
            );
            await onUpload(cropped);
            setPreview("");
            setImage(null);
        } catch (failure) {
            setError(failure.message || "The photo could not be uploaded.");
        } finally {
            setBusy(false);
        }
    }

    return (
        <>
            <input
                ref={inputRef}
                className="visually-hidden"
                type="file"
                accept="image/*"
                onChange={selectImage}
                aria-label="Choose a profile photo"
            />
            <button
                type="button"
                className={`button button-secondary avatar-upload-trigger ${compact ? "avatar-upload-compact" : ""}`}
                onClick={() => inputRef.current?.click()}
            >
                <span aria-hidden="true">{compact ? "📷" : "＋"}</span>
                {compact ? "Change photo" : "Upload photo"}
            </button>
            {error && !preview && (
                <p className="avatar-upload-error" role="alert">
                    {error}
                </p>
            )}
            {preview &&
                createPortal(
                    <div
                        className="modal-backdrop avatar-crop-backdrop"
                        role="presentation"
                        onMouseDown={(event) => {
                            if (event.target === event.currentTarget && !busy)
                                setPreview("");
                        }}
                    >
                        <section
                            className="modal modal-narrow avatar-crop-modal"
                            role="dialog"
                            aria-modal="true"
                            aria-labelledby="avatar-crop-title"
                        >
                            <div className="modal-heading">
                                <div>
                                    <p className="eyebrow">PROFILE PHOTO</p>
                                    <h2 id="avatar-crop-title">
                                        Adjust your photo
                                    </h2>
                                </div>
                                <button
                                    type="button"
                                    className="icon-button"
                                    onClick={() => setPreview("")}
                                    disabled={busy}
                                    aria-label="Close"
                                >
                                    ×
                                </button>
                            </div>
                            <p className="muted">
                                Move the zoom slider to frame your photo in the
                                circle.
                            </p>
                            <div className="avatar-crop-preview">
                                <img
                                    src={preview}
                                    alt="Photo crop preview"
                                    style={{ transform: `scale(${zoom})` }}
                                />
                            </div>
                            <label className="field avatar-zoom-control">
                                <span>Zoom</span>
                                <input
                                    type="range"
                                    min="1"
                                    max="3"
                                    step="0.05"
                                    value={zoom}
                                    onChange={(event) =>
                                        setZoom(Number(event.target.value))
                                    }
                                />
                            </label>
                            {error && (
                                <div className="alert alert-error" role="alert">
                                    {error}
                                </div>
                            )}
                            <div className="modal-footer">
                                <button
                                    type="button"
                                    className="button button-secondary"
                                    onClick={() => setPreview("")}
                                    disabled={busy}
                                >
                                    Cancel
                                </button>
                                <button
                                    type="button"
                                    className="button button-primary"
                                    onClick={uploadCroppedImage}
                                    disabled={busy}
                                >
                                    {busy ? "Saving…" : "Save photo"}
                                </button>
                            </div>
                        </section>
                    </div>,
                    document.body,
                )}
        </>
    );
}
