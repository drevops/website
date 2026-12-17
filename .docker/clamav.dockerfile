# ClamAV container.
#
# @see https://hub.docker.com/r/clamav/clamav/tags
#
# Allow running ClamAV in rootless mode.
# @see https://github.com/Cisco-Talos/clamav/issues/478
#
# @see https://hub.docker.com/r/uselagoon/commons/tags
# @see https://github.com/uselagoon/lagoon-images/tree/main/images/commons

FROM uselagoon/commons:26.12.2@sha256:74eecbe91e455154f272f1c66654bfcc8b94c318c784736fa962f146ccba6d6e AS commons

FROM clamav/clamav-debian:1.5.5@sha256:e079692100c1c8b4d615dcecf9f198f192193cd384c66575680859823868676a

COPY --from=commons /lagoon /lagoon
COPY --from=commons /bin/fix-permissions /bin/ep /bin/docker-sleep /bin/wait-for /bin/

# hadolint ignore=DL3008 # the package set tracks the pinned base image
RUN apt-get update -qq && \
    DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends tzdata && \
    apt-get clean && rm -rf /var/lib/apt/lists/*

COPY .docker/config/clamav/clamav.conf /tmp/clamav.conf

RUN cat /tmp/clamav.conf >> /etc/clamav/clamd.conf && \
    rm /tmp/clamav.conf && \
    sed -i "s/^LogFile /# LogFile /g" /etc/clamav/clamd.conf && \
    sed -i "s/^#LogSyslog /LogSyslog /g" /etc/clamav/clamd.conf && \
    sed -i "s/^UpdateLogFile /# UpdateLogFile /g" /etc/clamav/freshclam.conf && \
    sed -i "s/^#LogSyslog /LogSyslog /g" /etc/clamav/freshclam.conf

# hadolint ignore=DL3066 # named account provided by the base image
USER root

RUN fix-permissions /var/lib/clamav

# hadolint ignore=DL3066 # named account provided by the base image
USER clamav

ENTRYPOINT [ "/init-unprivileged" ]
