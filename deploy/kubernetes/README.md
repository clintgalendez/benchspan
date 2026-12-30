# Cluster example

Render with `kubectl kustomize deploy/kubernetes`. The manifests describe a private Service and two stateless Apache replicas. They do not install databases, provision a cluster or expose an ingress.

1. Load the locally built image into your test cluster, or replace `benchspan:local` with an immutable image reference available to its nodes.
2. Provision MySQL and Redis with private connectivity. Create a Secret named `benchspan-runtime` in the same namespace using the keys in [the environment example](../../.env.example). Set a common random APP_KEY, APP_ENV=production, APP_DEBUG=false, the actual APP_URL, DB_HOST, DB_PASSWORD, REDIS_HOST and any Redis credentials. Enable secure session cookies behind TLS. Keep secrets outside source control.
3. Before rollout, use a single short-lived Job with that same image and Secret running `php artisan migrate --force`. For a disposable demonstration add `--seed`. Wait for success before updating pods. Plan backward-compatible schema changes for rolling updates.
4. Apply the rendered resources to an isolated test namespace. Wait for readiness and forward the Service port to exercise the board. Monitor JSON application events on stderr and Apache access logs.

The process probe at `/up` can succeed during a database outage. The readiness check at `/ready` also queries the machines table and reads the cache. Start with the example resource limits and measure before sizing a real deployment. TLS, ingress, database backups, and alerts remain operator responsibilities.
