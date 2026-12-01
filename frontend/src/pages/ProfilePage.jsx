import { useEffect, useState } from "react";
import { useApp, useAuth } from "../app/contexts.jsx";
import { api } from "../api/client.js";
import AvatarPicker, { UserAvatar } from "../components/AvatarPicker.jsx";
import { Field, PageHeading } from "../components/Common.jsx";

export default function ProfilePage() {
    const { user, setUser } = useAuth();
    const { notify } = useApp();
    const [profile, setProfile] = useState(null);
    const [busy, setBusy] = useState(true);
    const [error, setError] = useState("");
    useEffect(() => {
        api("/profile")
            .then((data) => setProfile(data.user))
            .catch((e) => setError(e.message))
            .finally(() => setBusy(false));
    }, []);
    async function submit(event) {
        event.preventDefault();
        const values = Object.fromEntries(new FormData(event.currentTarget));
        try {
            const data = await api("/profile", {
                method: "PUT",
                body: JSON.stringify(values),
            });
            setProfile(data.user);
            setUser({
                ...user,
                Email: data.user.Email,
                employee: data.user.employee,
            });
            notify("Profile updated.");
        } catch (failure) {
            setError(failure.message);
        }
    }
    async function uploadAvatar(file) {
        const body = new FormData();
        body.append("avatar", file, "profile.jpg");
        const data = await api("/profile/avatar", { method: "POST", body });
        setProfile(data.user);
        setUser((current) => ({ ...current, AvatarUrl: data.user.AvatarUrl }));
        notify("Profile photo updated.");
    }
    if (busy)
        return (
            <div className="state-box">
                <span className="spinner" /> Loading profile…
            </div>
        );
    return (
        <section className="page-stack">
            <PageHeading
                title="My profile"
                description="Keep your contact details up to date."
            />
            {error && <div className="alert alert-error">{error}</div>}
            <div className="profile-grid">
                <article className="card profile-identity">
                    <UserAvatar
                        name={profile?.employee?.FullName || profile?.Username}
                        src={profile?.AvatarUrl}
                        className="avatar-profile"
                    />
                    <h2>{profile?.employee?.FullName || profile?.Username}</h2>
                    <span className="role-badge">{profile?.Role}</span>
                    <p>
                        {profile?.employee?.JobTitle || "System administrator"}
                    </p>
                    <AvatarPicker onUpload={uploadAvatar} />
                    <button
                        className="button button-secondary"
                        onClick={() =>
                            window.location.assign("/change-password")
                        }
                    >
                        Change password
                    </button>
                </article>
                <form
                    className="card profile-form stack-form"
                    onSubmit={submit}
                >
                    <h2>Contact details</h2>
                    <Field
                        label="Email"
                        name="Email"
                        type="email"
                        value={profile?.Email || ""}
                        required
                    />
                    <Field
                        label="Phone"
                        name="Phone"
                        value={profile?.employee?.Phone || ""}
                    />
                    <button className="button button-primary">
                        Save profile
                    </button>
                </form>
            </div>
        </section>
    );
}
