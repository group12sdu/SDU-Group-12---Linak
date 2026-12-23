#ifndef HERDINGMODE_H
#define HERDINGMODE_H

#include <string>
extern "C"{
#include "./Network/example_http_client_util.h"
}
namespace software{
    struct HerdingMode{
        const std::string name_;
        const EXAMPLE_HTTP_REQUEST_T request_;
        const std::string displayed_name_;
    };
}
#endif