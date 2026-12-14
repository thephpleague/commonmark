FROM ruby:3.4-alpine@sha256:3af758c1d12f4eb19bd17502f489eadea68849810d609a4cf700ae323934b3ea

RUN apk add --no-cache git build-base libffi-dev

RUN bundle version

COPY entrypoint.sh /

ENTRYPOINT ["/entrypoint.sh"]
