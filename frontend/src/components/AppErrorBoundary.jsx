import { Component } from "react";

export default class AppErrorBoundary extends Component {
    state = { hasError: false, error: null, componentStack: "" };

    static getDerivedStateFromError(error) {
        return { hasError: true, error };
    }

    componentDidCatch(error, info) {
        console.error(
            "PeopleHub could not render this page.",
            error,
            info.componentStack,
        );
        this.setState({ componentStack: info.componentStack || "" });
    }

    render() {
        if (!this.state.hasError) return this.props.children;

        return (
            <main className="login-screen">
                <section
                    className="login-card"
                    role="alert"
                    aria-labelledby="render-error-title"
                >
                    <div className="brand-mark">PH</div>
                    <p className="eyebrow">PEOPLE OPERATIONS</p>
                    <h1 id="render-error-title">This page couldn’t load</h1>
                    <p className="muted">
                        Refresh PeopleHub to try again. If the problem
                        continues, contact your administrator.
                    </p>
                    {import.meta.env.DEV && this.state.error && (
                        <pre className="render-error-details">
                            {this.state.error.message}
                            {this.state.componentStack}
                        </pre>
                    )}
                    <button
                        className="button button-primary button-full"
                        onClick={() => window.location.reload()}
                    >
                        Refresh page
                    </button>
                </section>
            </main>
        );
    }
}
