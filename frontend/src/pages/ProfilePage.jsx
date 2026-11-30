import { useEffect, useState } from 'react';
import { useApp, useAuth } from '../app/contexts.jsx';
import { api } from '../api/client.js';
import { Field, PageHeading } from '../components/Common.jsx';

export default function ProfilePage() {
  const { user, setUser } = useAuth(); const { notify } = useApp();
  const [profile, setProfile] = useState(null); const [busy, setBusy] = useState(true); const [error, setError] = useState('');
  useEffect(() => { api('/profile').then((data) => setProfile(data.user)).catch((e) => setError(e.message)).finally(() => setBusy(false)); }, []);
  async function submit(event) {
    event.preventDefault(); const values = Object.fromEntries(new FormData(event.currentTarget));
    try { const data = await api('/profile', { method: 'PUT', body: JSON.stringify(values) }); setProfile(data.user); setUser({ ...user, Email: data.user.Email, employee: data.user.employee }); notify('Profile updated.'); }
    catch (failure) { setError(failure.message); }
  }
  if (busy) return <div className="state-box"><span className="spinner" /> Loading profile…</div>;
  return <section className="page-stack"><PageHeading title="My profile" description="Keep your contact details up to date." />{error && <div className="alert alert-error">{error}</div>}<div className="profile-grid"><article className="card profile-identity"><div className="avatar avatar-large">{(profile?.employee?.FullName || profile?.Username || 'U').slice(0, 1).toUpperCase()}</div><h2>{profile?.employee?.FullName || profile?.Username}</h2><span className="role-badge">{profile?.Role}</span><p>{profile?.employee?.JobTitle || 'System administrator'}</p><button className="button button-secondary" onClick={() => window.location.assign('/change-password')}>Change password</button></article><form className="card profile-form stack-form" onSubmit={submit}><h2>Contact details</h2><Field label="Email" name="Email" type="email" value={profile?.Email || ''} required /><Field label="Phone" name="Phone" value={profile?.employee?.Phone || ''} /><button className="button button-primary">Save profile</button></form></div></section>;
}
