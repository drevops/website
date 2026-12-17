# Nginx container.
#
# All web requests are sent to this container.
#
# @see https://hub.docker.com/r/uselagoon/nginx-drupal/tags
# @see https://github.com/uselagoon/lagoon-images/tree/main/images/nginx-drupal

ARG CLI_IMAGE
FROM ${CLI_IMAGE:-cli} AS cli

FROM uselagoon/nginx-drupal:26.12.2@sha256:9c650e50870e16c898792c39e9ffa3ff04c4fbf3e55e9e95ef99a45ec637c916

# Webroot is used for Nginx web root configuration.
ARG WEBROOT=web
ENV WEBROOT=${WEBROOT}

# hadolint ignore=DL3018 # the package set tracks the pinned base image
RUN apk add --no-cache tzdata

COPY ./.docker/config/nginx/redirects-map.conf /etc/nginx/redirects-map.conf

COPY ./.docker/config/nginx/maintenance.conf /etc/nginx/conf.d/drupal/server_prepend-maintenance.conf
COPY ./.docker/config/nginx/maintenance.html /etc/nginx/html/maintenance.html

COPY ./.docker/config/nginx/svg-sandbox.conf /etc/nginx/conf.d/drupal/location_prepend_svg_sandbox.conf

RUN fix-permissions /etc/nginx

COPY --from=cli /app /app
